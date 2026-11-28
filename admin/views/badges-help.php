<?php
// Badges Hilfe - Aufkleber + Drucker Tipps (Recherche 29.10.2026)
defined( 'ABSPATH' ) || exit;
$links = array(
	array( 'Avery Zweckform J8163-25 (Tintenstrahl, 99,1 × 38,1 mm, 14 pro Bogen)', 'https://www.preissuchmaschine.de/in-Buerobedarf/Etiketten/Avery-Zweckform-J8163-25.html' ),
	array( 'Avery Zweckform L7163-250 (Laser, 99,1 × 38,1 mm, 14 pro Bogen)', 'https://www.preissuchmaschine.de/in-Buerobedarf/Etiketten/Avery-Zweckform-L7163-250.html' ),
	array( 'Avery Zweckform Katalog Namensetiketten 2022 (PDF, andere Formate)', 'https://www.avery-zweckform.com/sites/default/files/2022-01/Namensetiketten_2022.pdf' ),
	array( 'Ratgeber: Event-Badges auf eigenem Laser- oder Tintenstrahldrucker drucken', 'https://run.events/blog/printing-event-badges-on-your-own-laser-or-inkjet-printer-or-preparing-them-for-the-professional-print-shops' ),
	array( 'Ratgeber: Namensschild-Drucker für Events (Thermo-Etikettendrucker)', 'https://www.azavista.com/blog/guide-to-name-badge-printer-for-events' ),
	array( 'Ratgeber: Namensschilder mit Etikettendruckern (Brother, Zebra)', 'https://whova.com/blog/name-badge-new-label-printers/' ),
);
?>
<section class="mc-card">
	<h2><?php esc_html_e( 'Welche Aufkleber? (Empfehlung)', 'multichannel' ); ?></h2>
	<p><?php esc_html_e( 'Die Fläche auf dem Badge ist 100 × 40 mm. Einen Bogen mit genau 100 × 40 mm habe ich bei der Recherche nicht gefunden. Das nächstliegende, weit verbreitete Standardformat ist 99,1 × 38,1 mm mit 14 Etiketten pro A4-Bogen (2 Spalten × 7 Reihen). Es passt in die weiße Fläche.', 'multichannel' ); ?></p>
	<ul class="mc-bullets">
		<li><strong><?php esc_html_e( 'Laserdrucker:', 'multichannel' ); ?></strong> <?php esc_html_e( 'Avery Zweckform L7163 oder gleichwertige Bögen im Format 99,1 × 38,1 mm.', 'multichannel' ); ?></li>
		<li><strong><?php esc_html_e( 'Tintenstrahldrucker:', 'multichannel' ); ?></strong> <?php esc_html_e( 'Avery Zweckform J8163 (Tintenstrahl-Variante). Beim Kauf auf „Inkjet" achten.', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Passende Vorlage ist schon angelegt: „Aufkleber 99,1 × 38,1 mm (A4, 14 pro Bogen …)". Die Ränder (oben 15,15 mm, links 4,65 mm, Abstand 2,5 mm) sind das Standardraster dieses Formats. Bitte mit einem Testdruck auf normalem Papier gegen einen Bogen halten.', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Viele Stück und vor Ort drucken: Ein Thermo-Etikettendrucker (z. B. Brother, Zebra, Dymo) ist laut den Ratgebern unten schneller und einfacher zu transportieren. Dafür bräuchten wir eine Vorlage in der Größe der Rolle (Papier „Etikettendrucker").', 'multichannel' ); ?></li>
		<li><?php esc_html_e( 'Direktdruck auf die Badge-Karte: Geht mit einem Laser- oder Tintenstrahldrucker, der Karton in A6 bzw. 4 Badges auf einem A4-Bogen durchzieht. Dafür gibt es die beiden Vorlagen „Direktdruck". Kartonstärke vorher am Drucker prüfen.', 'multichannel' ); ?></li>
	</ul>
	<p class="mc-muted"><?php esc_html_e( 'Hinweis: Die Angaben stammen aus einer Internet-Recherche am 29.10.2026 (Händlerseiten und Ratgeber), nicht aus Herstellerdatenblättern. Bitte vor dem Kauf Maße und Druckereignung auf der Produktseite prüfen. Die Links öffnen fremde Seiten.', 'multichannel' ); ?></p>
	<h3><?php esc_html_e( 'Links', 'multichannel' ); ?></h3>
	<ul class="mc-bullets">
		<?php foreach ( $links as $l ) : ?>
			<li><a href="<?php echo esc_url( $l[1] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $l[0] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</section>
