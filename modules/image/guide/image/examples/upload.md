# Upload Image

The following example shows how to handle uploading of an image, resize it and save it to a file. Be sure you have enabled the [Kohana/Image] module as discussed in getting started guide.

Assuming you are creating a web application that allows your members to upload their profile picture (avatar), the steps below explain how to do this.

## Controller

First we need to create a controller that handles the requests for uploading an image. We will name it `App\Controller\Avatar` (in `application/classes/Controller/Avatar.php`) and accessible through `/avatar` URL. Assuming that your project is located at [http://localhost/kohana](http://localhost/kohana), then our avatar controller is at [http://localhost/kohana/avatar](http://localhost/kohana/avatar).

For simplicity, the upload form will be on `index` action and `upload` action will process the uploaded file. This is what our controller now looks like. Please note that we are not using [Kohana/Controller/Template], just [Kohana/Controller].

~~~
<?php

namespace App\Controller;

class Avatar extends \Kohana\Controller
{
    public function action_index()
    {
        $view = \Kohana\View::factory('avatar/index');
        $this->response->body($view);
    }

    public function action_upload()
    {
        $view = \Kohana\View::factory('avatar/upload');
        $error_message = null;
        $filename = null;

        if ($this->request->method() === \Kohana\Request::POST) {
            if (isset($_FILES['avatar'])) {
                $filename = $this->_save_image($_FILES['avatar']);
            }
        }

        if (!$filename) {
            $error_message = 'There was a problem while uploading the image.
                Make sure it is uploaded and must be JPG/PNG/GIF file.';
        }

        $view->uploaded_file = $filename;
        $view->error_message = $error_message;
        $this->response->body($view);
    }

    protected function _save_image($image)
    {
        if (
            !\Kohana\Upload::valid($image)
            || !\Kohana\Upload::not_empty($image)
            || !\Kohana\Upload::type($image, ['jpg', 'jpeg', 'png', 'gif'])
        ) {
            return false;
        }

        $directory = DOCROOT . 'uploads/';

        if ($file = \Kohana\Upload::save($image, null, $directory)) {
            $filename = strtolower(\Kohana\Text::random('alphanumeric', 20)) . '.jpg';

            \Kohana\Image::factory($file)
                ->resize(200, 200, \Kohana\Image::AUTO)
                ->save($directory . $filename);

            // Delete the temporary file
            unlink($file);

            return $filename;
        }

        return false;
    }
}
~~~

We have `index` and `upload` actions. `index` action will display the upload form and `upload` action will process the uploaded image and provides feedback to the user.

In `upload` action, it checks if the request method was `POST`, then delegates the process to `_save_image()` method which in turn performs various checks and finally resize and save the image to the `uploads` directory.

## Views

For the upload form (the `index` action), the view is located at `views/avatar/index.php`.

~~~
<html>
    <head>
        <title>Upload Avatar</title>
    </head>
    <body>
        <h1>Upload your avatar</h1>
        <form id="upload-form" action="<?php echo \Kohana\URL::site('avatar/upload') ?>" method="post" enctype="multipart/form-data">
            <p>Choose file:</p>
            <p><input type="file" name="avatar" id="avatar" /></p>
            <p><input type="submit" name="submit" id="submit" value="Upload" /></p>
        </form>
    </body>
</html>
~~~

Take note of the action attribute. It points to our `avatar/upload` action whose view code goes to `views/avatar/upload.php`.

~~~
<html>
    <head>
        <title>Upload Avatar Result</title>
    </head>
    <body>
        <?php if ($uploaded_file): ?>
        <h1>Upload success</h1>
        <p>
            Here is your uploaded avatar:
            <img src="<?php echo \Kohana\URL::site("/uploads/$uploaded_file") ?>" alt="Uploaded avatar" />
        </p>
        <?php else: ?>
        <h1>Something went wrong with the upload</h1>
        <p><?php echo $error_message ?></p>
        <?php endif ?>
    </body>
</html>
~~~

When the upload is successful, a success message is displayed with the uploaded image displayed. Otherwise, when it fails, it displays an error message.

## Screenshots

Below are screenshots for this example.

![Upload image form](upload_form.jpg)

_Upload image form_

![Upload result page](upload_result.jpg)

_Upload result form_