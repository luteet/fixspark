export const libs = {
	js: [
		'node_modules/swiper/swiper-bundle.min.js', // Slider (Swiper) | npm i swiper | https://swiperjs.com/get-started
		'node_modules/@popperjs/core/dist/umd/popper.js', // Popper — positioning engine required by tippy.js (exposes window.Popper)
		'node_modules/tippy.js/dist/tippy.umd.js', // Tooltips (UMD build reads window.Popper at load)
		'node_modules/slim-select/dist/slimselect.js', // Select | npm i slim-select --save | https://www.npmjs.com/package/slim-select
		'node_modules/fslightbox/index.js', // Gallery | npm i fslightbox --save | https://www.npmjs.com/package/fslightbox
		'app/js/scroll-cue.min.js' // Animate on scroll
	],
	scss: [
		'node_modules/modern-normalize/modern-normalize.css',
		'node_modules/swiper/swiper.min.css', // Slider (Swiper)
		'node_modules/slim-select/dist/slimselect.css', // Select
		'node_modules/tippy.js/dist/backdrop.css', // Tooltips
		'node_modules/tippy.js/dist/border.css', // Tooltips
		'node_modules/tippy.js/dist/svg-arrow.css', // Tooltips
		'node_modules/tippy.js/dist/tippy.css', // Tooltips
		'app/css/base.css', // Animate on scroll
		'app/css/animations.css', // Animate on scroll
	]
}