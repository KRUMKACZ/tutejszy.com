        <footer id="footer" class="footer">
            <div class="container">
                <div class="footer-main">
                    <div class="footer-about">
                        <a href="/#home" class="footer-logo"> TUTEJSZY<span>.COM</span> </a>

                        <p class="footer-description">
                            Niewielka pracownia rzemieślnicza z Iławy, w której tradycja spotyka się z pasją do ręcznego
                            tworzenia wyjątkowych wyrobów skórzanych.
                        </p>

                        <p class="footer-motto">Ręcznie wykonane. Z pasją. Na lata.</p>
                    </div>

                    <div class="footer-column">
                        <h5>NAWIGACJA</h5>
                        <ul>
                            <li><a href="/#home">Strona główna</a></li>
                            <li><a href="/zamowienia/">Zamówienia</a></li>
                            <li><a href="/katalog/">Kolekcja</a></li>
                            <li><a href="/o-pracowni/">O pracowni</a></li><li><a href="/kontakt/">Kontakt</a></li><li><a href="/prywatnosc/">Prywatność</a></li>
                        </ul>
                    </div>

                    <div class="footer-column">
                        <h5>O PRACOWNI</h5>
                        <ul>
                            <li>Ręczne wykonanie</li>
                            <li>Starannie dobrane materiały</li>
                            <li>Indywidualne podejście</li>
                            <li>Pracownia od 2018 roku</li>
                        </ul>
                    </div>

                    <div class="footer-column footer-contact">
                        <h5>KONTAKT</h5>

                        <div class="contact-item">
                            <span class="contact-label">ADRES</span>
                            <p>Iława, 14-200<br />Polska</p>
                        </div>

                        <div class="contact-item">
                            <span class="contact-label">E-MAIL</span>
                            <p><a href="mailto:<?= e(workshopSettings()['email']) ?>"><?= e(workshopSettings()['email']) ?></a></p>
                        </div>

                        <?php if(workshopSettings()['phone']!==''): ?><div class="contact-item"><span class="contact-label">TELEFON</span><p><a href="tel:<?= e(preg_replace('/[^+0-9]/','',workshopSettings()['phone'])) ?>"><?= e(workshopSettings()['phone']) ?></a></p></div><?php endif; ?>
                    </div>
                </div>

                <div class="footer-bottom">
                    <div id="year" class="footer-copyright">© TUTEJSZY 2019 – <?= date("Y") ?></div>

                    <div class="footer-bottom-text">Wykonane z pasją i dbałością o każdy szczegół.</div>

                    <a href="#main-content" class="footer-top"> DO GÓRY ↑ </a>
                </div>
            </div>
        </footer>

