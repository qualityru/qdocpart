const gulp = require("gulp");
const sass = require("gulp-sass")(require("sass"));
const postcss = require("gulp-postcss");
const autoprefixer = require("autoprefixer");
const cssnano = require("cssnano");

let plugins = [
	autoprefixer()
	// cssnano()
];

gulp.task("sass", function () {
	return gulp.src("scss/**/*.scss")
		.pipe(sass().on("error", sass.logError))
		.pipe(postcss(plugins))
		.pipe(gulp.dest("../"));
});

gulp.task("watch", function () {
	gulp.watch("scss/**/*.scss", gulp.series("sass"));
});