<!DOCTYPE html>
<?php
/**
 * danke.php – Bestätigungsseite nach einer erfolgreichen Anfrage.
 * Gleiche Auswahl/-Design wie die Startseite. Die Anfragenummer kommt als
 * ?ref=SV-YYYYMMDD-XXXXXX und wird formatvalidiert + escaped ausgegeben.
 * Keine Weiterleitung, keine automatische Aktion; das Ausfüllen des Wizards
 * auf der Startseite bleibt der normale Weg.
 * (kein declare(strict_types=1): DOCTYPE muss vor jedem Statement stehen)
 */

$ref = '';
if (isset($_GET['ref'])) {
    $candidate = (string) $_GET['ref'];
    if (preg_match('/^SV-\d{8}-[0-9A-F]{6}$/i', $candidate)) {
        $ref = strtoupper(htmlspecialchars($candidate, ENT_QUOTES, 'UTF-8'));
    }
}
$pageTitle = 'Danke für Ihre Anfrage | Sorglosverkauf';
?>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="robots" content="noindex, nofollow">
<title>Danke für Ihre Anfrage | Sorglosverkauf</title>
<meta name="description" content="Ihre Anfrage ist bei uns eingegangen. Sie erhalten ein unverbindliches Angebot für Ihr Fahrzeug.">
<meta name="theme-color" content="#0F2438">
<link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
<link rel="icon" type="image/png" sizes="32x32" href="favicon.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preload" as="font" type="font/woff2" href="assets/fonts/barlow-condensed-latin-700.woff2" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="assets/fonts/source-sans-3-latin-400.woff2" crossorigin>
<link rel="preload" as="image" href="/assets/img/sorglosverkauf-mark.png">
<script src="/assets/js/loader.js?v=20261220-5"></script>
<link rel="stylesheet" href="assets/css/style.css?v=20261220-10">
</head>
<body>
<div class="site-loader" id="siteLoader" role="status" aria-live="polite"><img src="/assets/img/sorglosverkauf-mark.png" width="1024" height="508" alt=""><span class="visually-hidden">Sorglosverkauf wird geladen</span></div>
<a class="skip" href="#main">Zum Inhalt springen</a>

<header class="site-header" id="top">
  <div class="wrap hd">
    <a class="wm" href="/" aria-label="Sorglosverkauf, zur Startseite"><img src="/assets/img/sorglosverkauf-logo.svg" width="325" height="50" alt=""></a>
    <nav class="nav" aria-label="Hauptnavigation">
      <a href="/#ablauf">Ablauf</a>
      <a href="/#ankauf">Was wir kaufen</a>
      <a href="/#leistungen">Leistungen</a>
      <a href="/#faq">Fragen</a>
      <a href="/#kontakt">Kontakt</a>
    </nav>
    <div class="hd-act"><a class="btn btn-cta btn-sm" href="/#anfrage">Angebot anfragen</a></div>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="mobileNav">Menü</button>
  </div>
</header>
<div class="mnav" id="mobileNav" hidden>
  <nav aria-label="Mobile Navigation">
    <a href="/#anfrage">Angebot anfragen</a>
    <a href="/#ablauf">Ablauf</a>
    <a href="/#ankauf">Was wir kaufen</a>
    <a href="/#leistungen">Leistungen</a>
    <a href="/#faq">Fragen</a>
    <a href="/#kontakt">Kontakt</a>
  </nav>
</div>

<main id="main">
<section class="sec doc" aria-labelledby="dankeH">
  <div class="wrap">
    <div class="success" id="success">
      <p class="kicker">Anfrage eingegangen</p>
      <h1 tabindex="-1" id="dankeH">Danke, wir haben Ihre Anfrage.</h1>
      <?php if ($ref !== ''): ?>
      <div class="ref"><small>Ihre Anfragenummer</small><strong><?php echo $ref; ?></strong></div>
      <?php endif; ?>
      <p>Wir prüfen Ihre Angaben und melden uns innerhalb eines Werktags mit einem Angebot. Die Bestätigung wird an die E-Mail-Adresse gesendet, die Sie im Formular angegeben haben.</p>
      <ol>
        <li>Wir prüfen die Fahrzeugdaten und Fotos.</li>
        <li>Sie erhalten unser Angebot innerhalb eines Werktags.</li>
        <li>Bei Annahme vereinbaren wir die Übergabe.</li>
      </ol>
      <p><a class="btn btn-cta" href="/">Zurück zur Startseite</a></p>
    </div>
  </div>
</section>
</main>

<footer class="site-footer">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a class="wm" href="/" aria-label="Sorglosverkauf, zur Startseite"><img src="/assets/img/sorglosverkauf-logo-dark.svg" width="325" height="50" alt=""></a>
        <p>Autoankauf in Nürnberg und Umgebung.</p>
        <p class="foot-credit">Fotos: <a href="https://www.pexels.com" rel="noopener">Pexels</a> (Pexels-Lizenz).</p>
      </div>
      <div>
        <h3>Seiten</h3>
        <ul>
          <li><a href="/#anfrage">Angebot anfragen</a></li>
          <li><a href="/#ablauf">Ablauf</a></li>
          <li><a href="/#faq">Fragen</a></li>
          <li><a href="/#kontakt">Kontakt</a></li>
        </ul>
      </div>
      <div>
        <h3>Servicegebiet</h3>
        <ul>
          <li><a href="/autoankauf-nuernberg-umgebung/">Nürnberg und Umgebung</a></li>
          <li><a href="/autoankauf-fuerth/">Autoankauf Fürth</a></li>
          <li><a href="/autoankauf-erlangen/">Autoankauf Erlangen</a></li>
          <li><a href="/autoankauf-schwabach/">Autoankauf Schwabach</a></li>
          <li><a href="/autoankauf-herzogenaurach/">Autoankauf Herzogenaurach</a></li>
          <li><a href="/autoankauf-forchheim/">Autoankauf Forchheim</a></li>
          <li><a href="/autoankauf-roth/">Autoankauf Roth</a></li>
        </ul>
      </div>
      <div>
        <h3>Rechtliches</h3>
        <ul>
          <li><a href="impressum.html">Impressum</a></li>
          <li><a href="datenschutz.html">Datenschutz</a></li><li><a href="/agb.html">AGB</a></li>
        </ul>
      </div>
    </div>
    <div class="foot-bot">
      <span>© <span id="yr">2026</span> Sorglosverkauf</span>

    </div>
  </div>
</footer>

<nav class="action-bar" aria-label="Schnellaktionen">
  <a href="tel:+491774332416">Anrufen</a>
  <a href="https://wa.me/491774332416" rel="noopener">WhatsApp</a>
  <a class="go" href="/#anfrage">Angebot</a>
</nav>

<section class="cookie" id="cookie" role="dialog" aria-modal="false" aria-labelledby="ckTitle" hidden>
  <div class="wrap ck-in">
    <div>
      <div class="ck-title" id="ckTitle">Cookies</div>
      <p>Notwendige Speicherfunktionen sind aktiv. <strong>Google Analytics wird erst nach Ihrer Einwilligung geladen.</strong></p>
      <div class="ck-links"><button type="button" class="link-btn" id="ckToggle" aria-expanded="false" aria-controls="cookieOpts">Einstellungen</button><a href="datenschutz.html">Datenschutz</a></div>
    </div>
    <div class="ck-btns">
      <button class="btn btn-ink" type="button" id="ckReject">Nur notwendige</button>
      <button class="btn btn-ink" type="button" id="ckAccept">Alle akzeptieren</button>
    </div>
    <div class="ck-opts" id="cookieOpts" hidden><p class="ck-legal">Mit Ihrer Einwilligung kann Google Analytics Cookies von Google setzen und Informationen zur Nutzung dieser Website an Google übertragen. Ohne Einwilligung findet keine Übertragung statt.</p>
      <div class="opt-row"><div><strong>Notwendig</strong><span>Technisch erforderlich, zum Beispiel Ihre Cookie-Auswahl.</span></div><label class="switch"><span class="visually-hidden">Notwendige Cookies (immer aktiv)</span><input type="checkbox" checked disabled><i></i></label></div>
      <div class="opt-row"><div><strong>Google Analytics</strong><span>Reichweitenmessung mit Cookies von Google. Wird nur mit Ihrer Einwilligung geladen.</span></div><label class="switch"><span class="visually-hidden">Analyse-Cookies erlauben</span><input type="checkbox" id="ckAnalytics"><i></i></label></div>
      <p class="ck-status" id="ckStatus">Google Analytics wird nur nach Ihrer Einwilligung geladen.</p>
      <div><button class="btn btn-line btn-sm" type="button" id="ckSave" hidden>Auswahl speichern</button></div>
    </div>
  </div>
</section>

<script src="assets/js/site-config.js?v=20261220-5"></script>
<script src="assets/js/app.js?v=20261220-10" defer></script>
</body>
</html>
