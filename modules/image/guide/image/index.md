# Image

Kohana 3.x provides a simple yet powerful image manipulation module. The [Kohana/Image] module provides features that allows your application to resize images, crop, rotate, flip and many more.

## Drivers

[Kohana/Image] module ships with [Kohana/Image/GD] driver which requires `GD` extension enabled in your PHP installation, and
[Kohana/Image/Imagick] driver which requires the `imagick` PHP extension. Additional drivers can be created by extending
the [Kohana/Image] class.

The [Kohana/Image/GD] driver is the default. You can change this by providing an `image.default_driver` configuration option
- for example:

~~~
// application/config/image.php
<?php
return [
    'default_driver' => 'Imagick'
];
~~~

## Getting Started

Before using the image module, we must enable it first on `APPPATH/bootstrap.php`:

~~~
\Kohana\Kohana::modules([
    // ...
    'image' => MODPATH . 'image', // Image manipulation
    // ...
]);
~~~

Next: [Using the image module](using).
