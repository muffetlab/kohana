<?php

use Kohana\HTML;
use Kohana\Route;

?>
<h1>User Guide</h1>

<p>The following modules have user guide pages:</p>

<?php if (!empty($modules)): ?>

    <?php foreach ($modules as $url => $options): ?>

        <p>
            <strong><?php echo HTML::anchor(Route::get('docs/guide')->uri(['module' => $url]), $options['name']) ?></strong> -
            <?php echo $options['description'] ?>
        </p>

    <?php endforeach; ?>

<?php else: ?>

    <p class="error">I couldn't find any modules with user guide pages.</p>

<?php endif; ?>