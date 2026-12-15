
<h2>API</h2>
<ol class="menu">
    <?php foreach ($menu as $source => $namespaces): ?>
        <li><span><strong><?php echo $source ?></strong></span>
            <ol>
                <?php foreach ($namespaces as $namespace => $classes): sort($classes); ?>
                    <li><span><?php echo $namespace ?></span>
                        <ol>
                            <?php foreach ($classes as $class): ?>
                                <li><?php echo $class ?></li>
                            <?php endforeach ?>
                        </ol>
                    </li>
                <?php endforeach ?>
            </ol>
        </li>
    <?php endforeach ?>
</ol>
