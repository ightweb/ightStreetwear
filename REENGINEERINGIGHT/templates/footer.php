<?php
use App\Core\Config;
use App\Security\Auth;
?>
</main>

<section class="newsletter" aria-labelledby="newsletter-title">
  <div class="container newsletter__inner">
    <div>
      <h2 id="newsletter-title" class="section-title">Newsletter</h2>
      <p>Neue Drops, Restocks und Events aus 0711 zuerst. Kein Spam, jederzeit abbestellbar.</p>
    </div>
    <form class="newsletter__form" action="<?= url('/newsletter.php') ?>" method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
      <label for="nl-email" class="visually-hidden">E-Mail-Adresse</label>
      <input id="nl-email" type="email" name="email" placeholder="Deine E-Mail-Adresse" required maxlength="190" autocomplete="email">
      <button class="btn btn--dark" type="submit">Anmelden</button>
    </form>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="footer-highlights">
      <span class="footer-highlights__label">Footer Highlights</span>
      <a href="<?= url('/shop.php?kategorie=sets') ?>">Tracksuits</a>
      <a href="<?= url('/shop.php?kategorie=crewnecks') ?>">Crewnecks</a>
      <a href="<?= url('/shop.php?kategorie=joggers') ?>">Wide Joggers</a>
      <a href="<?= url('/shop.php?q=0711') ?>">0711 Edition</a>
      <a href="<?= url('/shop.php?kategorie=accessoires') ?>">Beanies</a>
    </div>

    <div class="footer-grid">
      <div>
        <p class="footer-title">Tops</p>
        <a href="<?= url('/shop.php?kategorie=crewnecks') ?>">Crewnecks</a>
        <a href="<?= url('/shop.php?kategorie=longsleeves') ?>">Longsleeves</a>
        <a href="<?= url('/shop.php?kategorie=tees') ?>">T-Shirts</a>
      </div>
      <div>
        <p class="footer-title">Bottoms</p>
        <a href="<?= url('/shop.php?kategorie=joggers') ?>">Joggers</a>
        <a href="<?= url('/shop.php?kategorie=sets') ?>">Tracksuits &amp; Sets</a>
      </div>
      <div>
        <p class="footer-title">Kundenservice</p>
        <a href="<?= url('/info.php?seite=versand') ?>">Versand</a>
        <a href="<?= url('/info.php?seite=retouren') ?>">Retouren</a>
        <a href="<?= url('/account/index.php') ?>">Mein Konto &amp; Treuepunkte</a>
        <a href="<?= url('/forgot.php') ?>">Passwort vergessen</a>
      </div>
      <div>
        <p class="footer-title">Rechtliches</p>
        <a href="<?= url('/info.php?seite=agb') ?>">AGB</a>
        <a href="<?= url('/info.php?seite=impressum') ?>">Impressum</a>
        <a href="<?= url('/info.php?seite=datenschutz') ?>">Datenschutz</a>
        <?php if (Config::isDev()): ?><a href="<?= url('/mailbox.php') ?>">Test-Mailbox (Dev)</a><?php endif; ?>
        <?php if (Auth::isAdmin()): ?><a href="<?= url('/admin/index.php') ?>">Admin-Bereich</a><?php endif; ?>
      </div>
    </div>

    <div class="footer-bottom">
      <img src="<?= asset('img/brand/ight-weiss.png') ?>" alt="IGHT" width="86" height="28">
      <span>© IGHT <?= date('Y') ?> · Studienprojekt – Zahlungen werden nur simuliert</span>
      <span class="online-indicator" data-online hidden><span class="dot" aria-hidden="true"></span><span data-online-count>–</span> online</span>
      <span class="footer-social">
        <a href="<?= url('/info.php?seite=brand') ?>" aria-label="IGHT Brand">IG</a>
        <a href="<?= url('/info.php?seite=brand') ?>" aria-label="IGHT Stories">TT</a>
      </span>
    </div>
  </div>
</footer>
</body>
</html>
