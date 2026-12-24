# Views

Views are files that contain the display information for your application. This is most commonly HTML, CSS and JavaScript but can be anything you require such as XML or JSON for AJAX output. The purpose of views is to keep this information separate from your application logic for easy reusability and cleaner code.

Views themselves can contain code used for displaying the data you pass into them. For example, looping through an array of product information and display each one on a new table row. Views are still PHP files, so you can use any code you normally would. However, you should try to keep your views as "dumb" as possible and retrieve all data you need in your controllers, then pass it to the view.

# Creating View Files

View files are stored in the `views` directory of the [filesystem](files). You can also create subdirectories within the `views` directory to organize your files. All the following examples are reasonable view files:

    APPPATH/views/home.php
    APPPATH/views/pages/about.php
    APPPATH/views/products/details.php
    MODPATH/error/views/errors/404.php
    MODPATH/common/views/template.php

## Loading Views

[Kohana/View] objects will typically be created inside a [Kohana/Controller](mvc/controllers) using the [Kohana/View::factory] method. Typically, the view is then assigned as the [Kohana/Request::$response] property or to another view.

    public function action_about()
    {
        $this->response->body(\Kohana\View::factory('pages/about'));
    }

When a view is assigned as the [Kohana/Response::body], as in the example above, it will automatically be rendered when necessary. To get the rendered result of a view you can call the [Kohana/View::render] method or just type cast it to a string. When a view is rendered, the view file is loaded and HTML is generated.

    public function action_index()
    {
        $view = \Kohana\View::factory('pages/about');

        // Render the view
        $about_page = $view->render();

        // Or just type cast it to a string
        $about_page = (string) $view;

        $this->response->body($about_page);
    }

## Variables in Views

Once view has been loaded, variables can be assigned to it using the [Kohana/View::set] and [Kohana/View::bind] methods.

    public function action_roadtrip()
    {
        $view = \Kohana\View::factory('user/roadtrip')
            ->set('places', ['Rome', 'Paris', 'London', 'New York', 'Tokyo'])
            ->bind('user', $this->user);

        // The view will have $places and $user variables
        $this->response->body($view);
    }

[!!] The only difference between `set()` and `bind()` is that `bind()` assigns the variable by reference. If you `bind()` a variable before it has been defined, the variable will be created with a value of `null`.

You can also assign variables directly to the View object. This is identical to calling `set()`;

    public function action_roadtrip()
    {
        $view = \Kohana\View::factory('user/roadtrip');

        $view->places = ['Rome', 'Paris', 'London', 'New York', 'Tokyo'];
        $view->user = $this->user;

        // The view will have $places and $user variables
        $this->response->body($view);
    }

### Global Variables

An application may have several view files that need access to the same variables. For example, to display a page title in both the header of your template and in the body of the page content. You can create variables that are accessible in any view using the [Kohana/View::set_global] and [Kohana/View::bind_global] methods.

    // Assign $page_title to all views
    \Kohana\View::bind_global('page_title', $page_title);

If the application has three views that are rendered for the home page: `template`, `template/sidebar`, and `pages/home`. First, an abstract controller to create the template will be created:

    // application/classes/Controller/Website.php
    namespace App\Controller;

    abstract class Website extends \Kohana\Controller\Template
    {

        public $page_title;

        public function before()
        {
            parent::before();

            // Make $page_title available to all views
            \Kohana\View::bind_global('page_title', $this->page_title);

            // Load $sidebar into the template as a view
            $this->template->sidebar = \Kohana\View::factory('template/sidebar');
        }

    }

Next, the home controller will extend `App\Controller\Website`:

    // application/classes/Controller/Home.php — App\Controller\Home
    class Home extends Website
    {

        public function action_index()
        {
            $this->page_title = 'Home';

            $this->template->content = \Kohana\View::factory('pages/home');
        }

    }

## Views Within Views

If you want to include another view within a view, there are two choices. By calling [Kohana/View::factory] you can sandbox the included view. This means that you will have to provide all the variables to the view using [Kohana/View::set] or [Kohana/View::bind]:

    // In your view file:

    // Only the $user variable will be available in "views/user/login.php"
    <?php echo \Kohana\View::factory('user/login')->bind('user', $user) ?>

The other option is to include the view directly, which makes all the current variables available to the included view:

    // In your view file:

    // Any variable defined in this view will be included in "views/message.php"
    <?php include \Kohana\Kohana::find_file('views', 'user/login') ?>

You can also assign a variable of your parent view to be the child view from within your controller. For example:

    // In your controller:

    public function action_index()
    {
        $view = \Kohana\View::factory('common/template');

        $view->title = "Some title";
        $view->body = \Kohana\View::factory('pages/foobar');
    }

    // In views/common/template.php:

    <html>
        <head>
            <title><?php echo $title ?></title>
        </head>
        <body>
            <?php echo $body ?>
        </body>
    </html>

Of course, you can also load an entire [Kohana/Request] within a view:

    <?php echo \Kohana\Request::factory('user/login')->execute() ?>

This is an example of \[HMVC], which makes it possible to create and read calls to other URLs within your application.