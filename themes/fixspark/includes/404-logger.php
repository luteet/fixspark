<?php
/**
 * Логгер 404-ошибок с разбивкой по месяцам.
 *
 * Что делает
 * ----------
 * Каждый запрос, который WordPress определил как 404 (is_404()), дописывается
 * одной строкой в файл текущего месяца:
 *
 *     wp-content/404-logs/404-2026-10.log
 *     wp-content/404-logs/404-2026-11.log
 *     ...
 *
 * Внутри файл — TSV: time, ip, method, url, referer, user_agent, lang.
 * Первые две строки файла — комментарий с описанием колонок, поэтому файл
 * удобно открывать в Excel / Numbers / LibreOffice (импорт с разделителем
 * «табуляция») или разбирать скриптом.
 *
 * Почему каталог в wp-content
 * ---------------------------
 * Логи не лежат в теме: выкладка темы (FTP/Git) не затирает историю, а сами
 * файлы не являются частью репозитория. Каталог автоматически закрывается
 * от прямого доступа через .htaccess (Apache) и пустой index.php.
 *
 * Когда пишем
 * -----------
 * Запрос-кандидат отмечается на хуке `wp` (приоритет 1), но сама запись
 * выполняется в shutdown-функции. Там уже известен ФИНАЛЬНЫЙ HTTP-статус
 * ответа, и в лог попадает только тот запрос, который действительно был
 * отдан посетителю с кодом 404.
 *
 * Если WordPress (redirect_canonical(), inc/services-404-redirect.php,
 * EPS-301-redirects и т.п.) успел отдать 301/302, посетитель увидел
 * редирект, а не 404, — такой запрос в лог НЕ пишется. Не попадают в лог
 * и ответы с другими кодами (410, 403, 200 и т.д.).
 *
 * Отключить эту проверку (логировать все 404-запросы, включая спасённые
 * редиректом) можно перед подключением файла:
 *
 *     define( 'WW_404_LOG_STRICT_STATUS', false );
 *
 * Что НЕ логируется
 * -----------------
 * - админка, AJAX, cron, WP-CLI, REST API;
 * - фиды, robots.txt, trackback, preview;
 * - запросы, которые были перенаправлены (301/302) вместо отдачи 404;
 * - 404-е, отданные веб-сервером (nginx/Apache) без участия WordPress.
 *
 * Подключение
 * -----------
 * В functions.php рядом с остальными include:
 *
 *     include_once ("inc/404-logger.php");
 *
 * @package WriterWorks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Настройки (можно переопределить в wp-config.php до подключения файла)
 * ---------------------------------------------------------------------- */

/**
 * Каталог логов.
 */
if ( ! defined( 'WW_404_LOG_DIR' ) ) {
	define( 'WW_404_LOG_DIR', WP_CONTENT_DIR . '/404-logs' );
}

/**
 * Префикс имени файла: 404-YYYY-MM.log.
 */
if ( ! defined( 'WW_404_LOG_FILE_PREFIX' ) ) {
	define( 'WW_404_LOG_FILE_PREFIX', '404-' );
}

/**
 * Сколько месяцев хранить. 0 — не удалять ничего.
 */
if ( ! defined( 'WW_404_LOG_KEEP_MONTHS' ) ) {
	define( 'WW_404_LOG_KEEP_MONTHS', 12 );
}

/**
 * Хук и его приоритет, на которых пишется запись.
 */
if ( ! defined( 'WW_404_LOG_HOOK' ) ) {
	define( 'WW_404_LOG_HOOK', 'wp' );
}

if ( ! defined( 'WW_404_LOG_PRIORITY' ) ) {
	define( 'WW_404_LOG_PRIORITY', 1 );
}

/**
 * Писать в лог только те запросы, которые реально получили HTTP 404.
 *
 * true  — запись выполняется на shutdown и только при финальном статусе 404.
 *         Запросы, спасённые редиректом (301/302), в лог не попадают.
 * false — логируются все запросы, которые WordPress посчитал 404, даже если
 *         затем отдал редирект.
 */
if ( ! defined( 'WW_404_LOG_STRICT_STATUS' ) ) {
	define( 'WW_404_LOG_STRICT_STATUS', true );
}

/**
 * Доверять ли заголовкам прокси (Cloudflare, X-Forwarded-For) при
 * определении IP. Включайте только если сайт реально стоит за прокси.
 */
if ( ! defined( 'WW_404_LOG_TRUST_PROXY' ) ) {
	define( 'WW_404_LOG_TRUST_PROXY', false );
}

/**
 * Подавлять повторы одинаковых записей (IP + метод + URL + UA) в течение
 * N секунд. 0 — не подавлять (полезно для аудита, но лог растёт быстрее).
 */
if ( ! defined( 'WW_404_LOG_DEDUPE_TTL' ) ) {
	define( 'WW_404_LOG_DEDUPE_TTL', 0 );
}

/**
 * Ограничения длины значений в строке лога.
 */
if ( ! defined( 'WW_404_LOG_MAX_URL_LENGTH' ) ) {
	define( 'WW_404_LOG_MAX_URL_LENGTH', 2048 );
}

if ( ! defined( 'WW_404_LOG_MAX_UA_LENGTH' ) ) {
	define( 'WW_404_LOG_MAX_UA_LENGTH', 512 );
}

if ( ! defined( 'WW_404_LOG_MAX_REFERER_LENGTH' ) ) {
	define( 'WW_404_LOG_MAX_REFERER_LENGTH', 1024 );
}

/**
 * Шаблоны URL, которые не нужно логировать (regex без разделителей,
 * регистр не важен). Пустой массив — логировать всё.
 */
if ( ! defined( 'WW_404_LOG_IGNORE_PATTERNS' ) ) {
	define( 'WW_404_LOG_IGNORE_PATTERNS', array() );
}

/* -------------------------------------------------------------------------
 * Пути и каталог
 * ---------------------------------------------------------------------- */

/**
 * Каталог логов с учётом фильтра.
 *
 * @return string
 */
function ww_404_log_dir() {
	return untrailingslashit( (string) apply_filters( 'ww_404_log_dir', WW_404_LOG_DIR ) );
}

/**
 * Гарантирует существование каталога и защищает его от прямого доступа.
 *
 * Результат кешируется на время запроса, чтобы не дёргать файловую систему
 * на каждый вызов.
 *
 * @param string $dir Каталог логов.
 * @return bool true, если каталог существует и доступен на запись.
 */
function ww_404_log_ensure_dir( $dir ) {
	static $ready = array();

	if ( isset( $ready[ $dir ] ) ) {
		return $ready[ $dir ];
	}

	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		$ready[ $dir ] = false;

		return false;
	}

	$htaccess = $dir . '/.htaccess';

	if ( ! file_exists( $htaccess ) ) {
		@file_put_contents( // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$htaccess,
			"Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n"
		);
	}

	$index = $dir . '/index.php';

	if ( ! file_exists( $index ) ) {
		@file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$ready[ $dir ] = is_writable( $dir );

	return $ready[ $dir ];
}

/**
 * Путь к файлу лога за месяц указанного момента времени.
 *
 * @param int|null    $timestamp Метка времени (по умолчанию — сейчас).
 * @param string|null $dir       Каталог (по умолчанию — ww_404_log_dir()).
 * @return string
 */
function ww_404_log_file( $timestamp = null, $dir = null ) {
	$timestamp = ( null === $timestamp ) ? time() : (int) $timestamp;
	$dir       = ( null === $dir ) ? ww_404_log_dir() : untrailingslashit( (string) $dir );

	return $dir . '/' . WW_404_LOG_FILE_PREFIX . wp_date( 'Y-m', $timestamp ) . '.log';
}

/* -------------------------------------------------------------------------
 * Сбор данных запроса
 * ---------------------------------------------------------------------- */

/**
 * Приводит значение к виду, безопасному для TSV-строки.
 *
 * @param string $value Значение.
 * @param int    $max   Максимальная длина.
 * @return string
 */
function ww_404_log_clean_value( $value, $max ) {
	$value = (string) $value;

	// Табуляция и переводы строк ломают формат, управляющие символы не нужны.
	$value = str_replace( array( "\t", "\r", "\n" ), ' ', $value );
	$value = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $value );
	$value = trim( (string) $value );

	$max = (int) $max;

	if ( $max > 0 && strlen( $value ) > $max ) {
		$value = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	return $value;
}

/**
 * IP посетителя.
 *
 * @return string
 */
function ww_404_log_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] )
		? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
		: '';

	if ( WW_404_LOG_TRUST_PROXY ) {
		$candidates = array();

		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidates[] = wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] );
		}

		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			foreach ( explode( ',', (string) wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) as $part ) {
				$candidates[] = $part;
			}
		}

		if ( ! empty( $_SERVER['HTTP_X_REAL_IP'] ) ) {
			$candidates[] = wp_unslash( $_SERVER['HTTP_X_REAL_IP'] );
		}

		foreach ( $candidates as $candidate ) {
			$candidate = trim( sanitize_text_field( (string) $candidate ) );

			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
				break;
			}
		}
	}

	return $ip;
}

/**
 * Полный запрошенный URL: путь + query string.
 *
 * @return string
 */
function ww_404_log_request_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

	if ( '' === $uri ) {
		$uri = '/';
	}

	return (string) $uri;
}

/**
 * Referer запроса — именно внешний, поэтому не wp_get_referer(),
 * который отбрасывает «чужие» адреса.
 *
 * @return string
 */
function ww_404_log_request_referer() {
	return isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '';
}

/**
 * Запись лога для текущего запроса.
 *
 * @return array<string,string>
 */
function ww_404_log_entry() {
	$method = isset( $_SERVER['REQUEST_METHOD'] )
		? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
		: 'GET';

	$lang = '';

	if ( function_exists( 'pll_current_language' ) ) {
		$current = pll_current_language();

		if ( is_string( $current ) ) {
			$lang = $current;
		}
	}

	$entry = array(
		'time'       => wp_date( 'Y-m-d H:i:s' ),
		'ip'         => ww_404_log_client_ip(),
		'method'     => $method,
		'url'        => ww_404_log_request_url(),
		'referer'    => ww_404_log_request_referer(),
		'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '',
		'lang'       => $lang,
	);

	/**
	 * Позволяет дополнить или изменить запись перед записью в файл.
	 *
	 * @param array<string,string> $entry Данные запроса.
	 */
	return (array) apply_filters( 'ww_404_log_entry', $entry );
}

/* -------------------------------------------------------------------------
 * Проверки «писать или нет»
 * ---------------------------------------------------------------------- */

/**
 * Подходит ли URL под список исключений.
 *
 * @param string $url Запрошенный URL.
 * @return bool
 */
function ww_404_log_is_ignored( $url ) {
	$patterns = (array) WW_404_LOG_IGNORE_PATTERNS;

	foreach ( $patterns as $pattern ) {
		$pattern = trim( (string) $pattern );

		if ( '' === $pattern ) {
			continue;
		}

		if ( preg_match( '#' . $pattern . '#i', $url ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Повтор того же самого запроса в пределах WW_404_LOG_DEDUPE_TTL.
 *
 * @param array<string,string> $entry Запись лога.
 * @return bool
 */
function ww_404_log_is_duplicate( $entry ) {
	$ttl = (int) WW_404_LOG_DEDUPE_TTL;

	if ( $ttl <= 0 ) {
		return false;
	}

	$key = 'ww_404_log_dd_' . md5(
		( isset( $entry['ip'] ) ? $entry['ip'] : '' ) . '|' .
		( isset( $entry['method'] ) ? $entry['method'] : '' ) . '|' .
		( isset( $entry['url'] ) ? $entry['url'] : '' ) . '|' .
		( isset( $entry['user_agent'] ) ? $entry['user_agent'] : '' )
	);

	if ( false !== get_transient( $key ) ) {
		return true;
	}

	set_transient( $key, 1, $ttl );

	return false;
}

/* -------------------------------------------------------------------------
 * Запись
 * ---------------------------------------------------------------------- */

/**
 * Шапка нового файла лога.
 *
 * @return string
 */
function ww_404_log_header() {
	return sprintf(
		"# 404 log - %s (%s, %s)\n# columns: time\tip\tmethod\turl\treferer\tuser_agent\tlang\n",
		wp_date( 'Y-m' ),
		wp_timezone_string(),
		home_url( '/' )
	);
}

/**
 * Дописывает запись в файл месяца.
 *
 * Файл открывается в режиме дозаписи с эксклюзивной блокировкой, поэтому
 * параллельные запросы не перемешивают строки и не теряют данные.
 *
 * @param array<string,string> $entry Запись лога.
 * @return bool true при успешной записи.
 */
function ww_404_log_write( $entry ) {
	static $reported = false;

	$dir = ww_404_log_dir();

	if ( ! ww_404_log_ensure_dir( $dir ) ) {
		if ( ! $reported ) {
			$reported = true;
			error_log( sprintf( '[ww-404-log] Каталог логов недоступен для записи: %s', $dir ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		return false;
	}

	$file = ww_404_log_file( null, $dir );

	$values = array(
		ww_404_log_clean_value( isset( $entry['time'] ) ? $entry['time'] : '', 19 ),
		ww_404_log_clean_value( isset( $entry['ip'] ) ? $entry['ip'] : '', 45 ),
		ww_404_log_clean_value( isset( $entry['method'] ) ? $entry['method'] : '', 10 ),
		ww_404_log_clean_value( isset( $entry['url'] ) ? $entry['url'] : '', WW_404_LOG_MAX_URL_LENGTH ),
		ww_404_log_clean_value( isset( $entry['referer'] ) ? $entry['referer'] : '', WW_404_LOG_MAX_REFERER_LENGTH ),
		ww_404_log_clean_value( isset( $entry['user_agent'] ) ? $entry['user_agent'] : '', WW_404_LOG_MAX_UA_LENGTH ),
		ww_404_log_clean_value( isset( $entry['lang'] ) ? $entry['lang'] : '', 10 ),
	);

	$line = implode( "\t", $values ) . "\n";

	/**
	 * Позволяет изменить готовую строку лога.
	 *
	 * @param string               $line  Строка без завершающего перевода.
	 * @param array<string,string> $entry Данные запроса.
	 */
	$line = (string) apply_filters( 'ww_404_log_line', $line, $entry );

	$handle = @fopen( $file, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen, WordPress.PHP.NoSilencedErrors.Discouraged

	if ( ! $handle ) {
		if ( ! $reported ) {
			$reported = true;
			error_log( sprintf( '[ww-404-log] Не удалось открыть файл лога: %s', $file ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		return false;
	}

	flock( $handle, LOCK_EX );

	$stat = fstat( $handle );

	if ( is_array( $stat ) && 0 === (int) $stat['size'] ) {
		fwrite( $handle, ww_404_log_header() );
	}

	$written = fwrite( $handle, $line );

	fflush( $handle );
	flock( $handle, LOCK_UN );
	fclose( $handle );

	return false !== $written;
}

/* -------------------------------------------------------------------------
 * Очистка старых месяцев
 * ---------------------------------------------------------------------- */

/**
 * Удаляет файлы месяцев старше WW_404_LOG_KEEP_MONTHS.
 *
 * @return int Количество удалённых файлов.
 */
function ww_404_log_cleanup() {
	$keep = (int) WW_404_LOG_KEEP_MONTHS;

	if ( $keep <= 0 ) {
		return 0;
	}

	$dir = ww_404_log_dir();

	if ( ! is_dir( $dir ) ) {
		return 0;
	}

	$threshold = wp_date( 'Y-m', strtotime( '-' . $keep . ' months', time() ) );
	$removed   = 0;

	foreach ( (array) glob( $dir . '/' . WW_404_LOG_FILE_PREFIX . '*.log' ) as $file ) {
		$month = substr( basename( $file ), strlen( WW_404_LOG_FILE_PREFIX ), 7 );

		if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			continue;
		}

		// Оставляем пороговый месяц и все более новые.
		if ( strcmp( $month, $threshold ) >= 0 ) {
			continue;
		}

		if ( @unlink( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$removed++;
		}
	}

	return $removed;
}

/**
 * Запускает очистку не чаще одного раза в сутки.
 *
 * @return void
 */
function ww_404_log_maybe_cleanup() {
	if ( (int) WW_404_LOG_KEEP_MONTHS <= 0 ) {
		return;
	}

	if ( false !== get_transient( 'ww_404_log_cleanup' ) ) {
		return;
	}

	set_transient( 'ww_404_log_cleanup', 1, DAY_IN_SECONDS );
	ww_404_log_cleanup();
}

/* -------------------------------------------------------------------------
 * Обработчик
 * ---------------------------------------------------------------------- */

/**
 * Хранит запись текущего 404-запроса до момента shutdown.
 *
 * @param array<string,string>|null $entry Запись (null — только чтение).
 * @return array<string,string>|null
 */
function ww_404_log_pending( $entry = null ) {
	static $pending = null;

	if ( null !== $entry ) {
		$pending = $entry;
	}

	return $pending;
}

/**
 * Отмечает текущий 404-запрос как кандидата на запись в лог.
 *
 * Сама запись откладывается до shutdown: только там известен финальный
 * HTTP-статус ответа. Если WordPress (redirect_canonical(),
 * inc/services-404-redirect.php, EPS и т.п.) отдал 301/302, посетитель
 * увидел редирект, а не 404, — такой запрос в лог не попадает.
 *
 * @return void
 */
function ww_404_log_record() {
	static $registered = false;

	if ( ! apply_filters( 'ww_404_log_enabled', true ) ) {
		return;
	}

	if ( ! is_404() ) {
		return;
	}

	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| ( defined( 'WP_CLI' ) && WP_CLI )
		|| ( defined( 'DOING_CRON' ) && DOING_CRON )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
	) {
		return;
	}

	if ( is_feed() || is_robots() || is_trackback() || is_preview() ) {
		return;
	}

	ww_404_log_pending( ww_404_log_entry() );

	if ( ! $registered ) {
		$registered = true;
		register_shutdown_function( 'ww_404_log_flush' );
	}
}
add_action( WW_404_LOG_HOOK, 'ww_404_log_record', WW_404_LOG_PRIORITY );

/**
 * Финальный HTTP-статус ответа.
 *
 * http_response_code() может вернуть 0 в SAPI, который не сообщает код
 * (или в CLI). В таком случае опираемся на решение WordPress: до этой точки
 * доходят только запросы с is_404() === true.
 *
 * @return int
 */
function ww_404_log_response_status() {
	$status = (int) http_response_code();

	return ( $status > 0 ) ? $status : 404;
}

/**
 * Пишет в лог только те запросы, которые реально получили HTTP 404.
 *
 * Вызывается на shutdown, когда ответ уже отправлен и известен фактический
 * код статуса.
 *
 * @return void
 */
function ww_404_log_flush() {
	$entry = ww_404_log_pending();

	if ( ! is_array( $entry ) ) {
		return;
	}

	$status = ww_404_log_response_status();

	if ( WW_404_LOG_STRICT_STATUS && 404 !== $status ) {
		/**
		 * Запрос не был отдан как 404 (редирект 301/302, 410, 200 и т.п.).
		 *
		 * @param array<string,string> $entry  Данные запроса.
		 * @param int                  $status Фактический HTTP-статус.
		 */
		do_action( 'ww_404_log_skipped', $entry, $status );

		return;
	}

	if ( ww_404_log_is_ignored( isset( $entry['url'] ) ? $entry['url'] : '' ) ) {
		return;
	}

	if ( ! apply_filters( 'ww_404_log_should_log', true, $entry, $status ) ) {
		return;
	}

	if ( ww_404_log_is_duplicate( $entry ) ) {
		return;
	}

	ww_404_log_write( $entry );
	ww_404_log_maybe_cleanup();
}

/* -------------------------------------------------------------------------
 * Хелперы для чтения логов (отчёты, админка, CLI)
 * ---------------------------------------------------------------------- */

/**
 * Список доступных месяцев: 'YYYY-MM' => путь к файлу (свежие сверху).
 *
 * @return array<string,string>
 */
function ww_404_log_months() {
	$dir    = ww_404_log_dir();
	$months = array();

	if ( ! is_dir( $dir ) ) {
		return $months;
	}

	foreach ( (array) glob( $dir . '/' . WW_404_LOG_FILE_PREFIX . '*.log' ) as $file ) {
		$month = substr( basename( $file ), strlen( WW_404_LOG_FILE_PREFIX ), 7 );

		if ( preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			$months[ $month ] = $file;
		}
	}

	krsort( $months );

	return $months;
}

/**
 * Читает записи за месяц.
 *
 * @param string $month Месяц в формате YYYY-MM.
 * @param int    $limit Сколько последних записей вернуть (0 — все).
 * @return array<int,array<string,string>>
 */
function ww_404_log_read( $month, $limit = 0 ) {
	$months = ww_404_log_months();

	if ( ! isset( $months[ $month ] ) ) {
		return array();
	}

	$lines = file( $months[ $month ], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_file

	if ( ! is_array( $lines ) ) {
		return array();
	}

	$rows = array();

	foreach ( $lines as $line ) {
		if ( '' === $line || '#' === $line[0] ) {
			continue;
		}

		$parts = explode( "\t", $line );

		if ( count( $parts ) < 4 ) {
			continue;
		}

		$rows[] = array(
			'time'       => $parts[0],
			'ip'         => $parts[1],
			'method'     => $parts[2],
			'url'        => $parts[3],
			'referer'    => isset( $parts[4] ) ? $parts[4] : '',
			'user_agent' => isset( $parts[5] ) ? $parts[5] : '',
			'lang'       => isset( $parts[6] ) ? $parts[6] : '',
		);
	}

	$limit = (int) $limit;

	if ( $limit > 0 ) {
		$rows = array_slice( $rows, -$limit );
	}

	return $rows;
}
