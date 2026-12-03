# Potting Soil

Potting Soil is toolkit for WordPress plugins and/or themes built by Radish Concepts.

_You are free to use this package, but please note that we do not provide support as it is an internal package. Of 
course it is possible to report issues. We will undoubtedly read them, and who knows, we may also do something with 
them :-)_

## Installation

Just run the following command to require the package:

```composer require radishconcepts/potting-soil```

## Assets (and the Vite dev server)

`Theme` and `Plugin` can register the built assets of your theme or plugin. The file modification time is used as the
version, so browsers get a fresh file after every build.

```php
use RadishConcepts\PottingSoil\Theme;

Theme::enqueue_style( 'my-theme-styles', 'assets/css/style.css' );
Theme::enqueue_script( 'my-theme-scripts', 'assets/js/main.js', [ 'jquery' ] );

// Or register first, e.g. to localize the script.
Theme::register_script( 'my-theme-scripts', 'assets/js/main.js', [ 'jquery' ] );
wp_localize_script( 'my-theme-scripts', 'theme_js_data', [] );
wp_enqueue_script( 'my-theme-scripts' );
```

The file paths are relative to the theme or plugin. Scripts load in the footer by default.

### Hot module replacement

When the Vite dev server of [scaffold-wordpress](https://github.com/radishconcepts/scaffold-wordpress) runs
(`npm run dev`), it writes `wp-content/.vite-hot`. On a `local` environment (`WP_ENVIRONMENT_TYPE`), the methods above
then load the assets from the dev server instead, with hot module replacement. Without that file, or on any other
environment, the built files are used.

| Filter                       | Default                                     | Use                                     |
|------------------------------|---------------------------------------------|-----------------------------------------|
| `potting_soil_vite_enabled`  | `wp_get_environment_type() === 'local'`     | Allow the dev server on other environments. |
| `potting_soil_vite_hot_file` | `WP_CONTENT_DIR . '/.vite-hot'`             | Read the hot file from somewhere else.  |

