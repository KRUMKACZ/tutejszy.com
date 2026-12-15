        <header class="header">
            <div class="navigation-fixed-top">
                <div class="border-wrap">
                    <div class="container">
                        <nav class="nav" aria-label="Nawigacja główna">
                            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-navigation">MENU ☰</button>
                            <ul class="navbar" id="main-navigation">
                                <?php foreach (NAV as $url => $label): ?>
                                <li class="item-nav"><a href="<?= e($url) ?>"<?= $path === $url ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>

</header>