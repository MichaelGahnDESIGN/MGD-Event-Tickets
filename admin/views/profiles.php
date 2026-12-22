<?php
// Profile + Einladungen (Speaker/Aussteller)
defined( 'ABSPATH' ) || exit;

$post  = admin_url( 'admin-post.php' );
// Seite Speaker (mc-profile) oder Aussteller-Profile (mc-profile-ex)
$only    = 'mc-profile-ex' === $slug ? MC_Profiles::EXHIBITOR : MC_Profiles::SPEAKER;
$is_spk  = MC_Profiles::SPEAKER === $only;
$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification
if ( $edit_id >= 0 ) {
	include MC_DIR . 'admin/views/' . ( $is_spk ? 'profiles-edit.php' : 'profiles-edit-ex.php' );
	return;
}
$kinds = array( MC_Profiles::SPEAKER => __( 'Speaker', 'multichannel' ), MC_Profiles::EXHIBITOR => __( 'Aussteller', 'multichannel' ) );
// kommt vorgewählt aus Programm/Partnerliste
$pre_kind = $only;
$pre_link = isset( $_GET['link'] ) ? absint( $_GET['link'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
$new_id   = isset( $_GET['neu'] ) ? absint( $_GET['neu'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
$new      = $new_id ? MC_Invites::get( $new_id ) : null;
$speakers = MC_Program::speakers();
$partners = MC_Partners::all( array() );
$invites  = array_values( array_filter( MC_Invites::rows(), static fn( $r ) => $r['kind'] === $only ) );
$profiles = MC_Profiles::all( $only );
$contacts = $is_spk ? MC_Speaker_Contact::all() : array();
$stat     = array( 'open' => __( 'an', 'multichannel' ), 'used' => __( 'benutzt', 'multichannel' ), 'off' => __( 'aus', 'multichannel' ) );
$help     = '<p>' . esc_html__( 'So läuft es: Speaker kannst du hier selbst anlegen oder per E-Mail einladen. Wer eingeladen wird, legt über den persönlichen Link ein Konto an und füllt sein Profil auf der Website aus (erst als Entwurf). Du schaust es an und veröffentlichst. Aus den veröffentlichten Speakern entstehen die Speaker-Übersicht und die einzelnen Speaker-Seiten automatisch.', 'multichannel' ) . '</p>';
?>
<div class="wrap mc-wrap">
	<header class="mc-head"><h1><?php echo esc_html( $title ); ?></h1><span class="mc-pill"><?php echo esc_html( 'v' . MC_VERSION ); ?></span><?php MC_Help::icon( $title, $help ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="mc-head-btns" style="margin-left:auto;display:flex;gap:8px"><button type="button" class="button button-primary" id="mc-inv-open2"><?php esc_html_e( 'Einladen', 'multichannel' ); ?></button><button type="button" class="button mc-link-open" data-kind="<?php echo esc_attr( $only ); ?>" style="background:#D9076D;border-color:#D9076D;color:#fff"><?php esc_html_e( 'Verknüpfen', 'multichannel' ); ?></button></span></header>
	<?php MC_Actions::show_flash(); ?>
	<?php include MC_DIR . 'admin/views/profiles-help.php'; ?>

	<?php if ( $new && 'open' === MC_Invites::status( $new ) ) : $d = MC_Invites::default_mail( $new ); ?>
		<section class="mc-card" style="border-left:4px solid var(--mc-primary,#D9076D)">
			<h2><?php esc_html_e( 'Dein neuer Link', 'multichannel' ); ?> – <?php echo esc_html( MC_Invites::target_name( $new ) ); ?></h2>
			<p><input type="text" readonly class="large-text code" id="mc-new-link" value="<?php echo esc_attr( MC_Invites::link( $new ) ); ?>" onclick="this.select()"></p>
			<p><button type="button" class="button button-primary mc-copy" data-link="<?php echo esc_attr( MC_Invites::link( $new ) ); ?>"><?php esc_html_e( 'Link kopieren', 'multichannel' ); ?></button></p>
			<h3><?php esc_html_e( 'Oder per E-Mail senden', 'multichannel' ); ?></h3>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<input type="hidden" name="action" value="mc_inv_mail"><input type="hidden" name="id" value="<?php echo (int) $new['id']; ?>">
				<?php wp_nonce_field( 'mc_inv_mail' ); ?>
				<p><label><?php esc_html_e( 'An (E-Mail)', 'multichannel' ); ?><br><input type="email" name="to" class="regular-text" value="<?php echo esc_attr( (string) $new['email'] ); ?>" required></label></p>
				<p><label><?php esc_html_e( 'Betreff', 'multichannel' ); ?><br><input type="text" name="subject" class="large-text" value="<?php echo esc_attr( $d['subject'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Text ({link} wird durch den Link ersetzt)', 'multichannel' ); ?><br><textarea name="body" rows="10" class="large-text"><?php echo esc_textarea( $d['body'] ); ?></textarea></label></p>
				<p><button class="button button-primary"><?php esc_html_e( 'E-Mail senden', 'multichannel' ); ?></button></p>
			</form>
		</section>
	<?php endif; ?>

	<section class="mc-card">
		<p style="margin:0"><button type="button" class="button button-primary button-hero" id="mc-inv-open"><?php echo esc_html( $is_spk ? __( 'Speaker einladen', 'multichannel' ) : __( 'Aussteller einladen', 'multichannel' ) ); ?></button>
			<a class="button button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=' . ( $is_spk ? 'mc-profile' : 'mc-profile-ex' ) . '&edit=0' ) ); ?>"><?php echo esc_html( $is_spk ? __( 'Speaker selbst anlegen', 'multichannel' ) : __( 'Neuen Aussteller hinzufügen', 'multichannel' ) ); ?></a></p>
		<p class="description"><?php esc_html_e( 'Einladen: E-Mail eintragen, absenden. Die Person bekommt einen persönlichen Link und legt damit ihr Konto an. Nur so ist eine Registrierung möglich.', 'multichannel' ); ?></p>
	</section>

	<div class="mc-inv-modal" id="mc-inv-modal" hidden>
		<div class="mc-inv-win" role="dialog" aria-modal="true" aria-labelledby="mc-inv-t">
			<h2 id="mc-inv-t"><?php esc_html_e( 'Einladung senden', 'multichannel' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<input type="hidden" name="action" value="mc_inv_send"><?php wp_nonce_field( 'mc_inv_send' ); ?>
				<p><strong><?php esc_html_e( '1. Wen willst du einladen?', 'multichannel' ); ?></strong><br>
					<label><input type="radio" name="kind" value="speaker" <?php checked( $is_spk ); ?>> <?php esc_html_e( 'Speaker', 'multichannel' ); ?></label>
					<label style="margin-left:14px"><input type="radio" name="kind" value="exhibitor" <?php checked( ! $is_spk ); ?>> <?php esc_html_e( 'Aussteller', 'multichannel' ); ?></label></p>
				<?php foreach ( array( 'speaker', 'exhibitor' ) as $ik ) : ?>
				<p data-k="<?php echo esc_attr( $ik ); ?>"><label><strong><?php esc_html_e( '2. Welcher Eintrag?', 'multichannel' ); ?></strong><br>
					<select name="link_id" id="mc-inv-link-<?php echo esc_attr( $ik ); ?>" class="regular-text" data-k="<?php echo esc_attr( $ik ); ?>">
						<option value=""><?php esc_html_e( '– bitte wählen –', 'multichannel' ); ?></option>
						<option value="0"><?php echo esc_html( 'speaker' === $ik ? __( '➕ Neuen Speaker anlegen', 'multichannel' ) : __( '➕ Neuen Aussteller anlegen', 'multichannel' ) ); ?></option>
						<?php foreach ( MC_Profile_Link::targets( $ik ) as $tr ) : ?><option value="<?php echo (int) $tr['id']; ?>" <?php disabled( $tr['used'] ); ?>><?php echo esc_html( $tr['name'] . ( $tr['used'] ? ' – ' . __( 'hat schon ein Konto', 'multichannel' ) : '' ) ); ?></option><?php endforeach; ?>
					</select></label></p>
				<?php endforeach; ?>
				<p id="mc-inv-newbox" hidden><label><?php esc_html_e( 'Name des neuen Eintrags (Person oder Firma)', 'multichannel' ); ?><br><input type="text" name="name" class="regular-text" maxlength="120" id="mc-inv-name"></label></p>
				<p><label><?php esc_html_e( 'E-Mail-Adresse', 'multichannel' ); ?><br><input type="email" name="email" class="regular-text" required id="mc-inv-mail" autocomplete="off"></label></p>
				<p class="description"><?php esc_html_e( 'Das Konto ist fest an diese E-Mail-Adresse gebunden.', 'multichannel' ); ?></p>
				<p><button class="button button-primary"><?php esc_html_e( 'Absenden', 'multichannel' ); ?></button> <button type="button" class="button" id="mc-inv-close"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></button></p>
			</form>
		</div>
	</div>

	<?php MC_Profile_Link::modal_html( 'profiles', $only ); ?>
	<?php include MC_DIR . 'admin/views/profiles-bar.php'; ?>
	<?php include MC_DIR . 'admin/views/profiles-invites.php'; ?>
	<?php
	$wait_all = array_map( 'intval', array_column( MC_Profile_Notify::waiting_profiles(), 'id' ) );
	$approve  = array_values( array_filter( $profiles, static fn( $r ) => (int) $r['user_id'] > 0 && in_array( (int) $r['id'], $wait_all, true ) ) );
	$nolink   = array_values( array_filter( $profiles, static fn( $r ) => 0 === (int) $r['user_id'] ) );
	foreach ( array( 'profiles' => $profiles, 'approve' => $approve, 'nolink' => $nolink ) as $pane => $list ) {
		include MC_DIR . 'admin/views/profiles-table.php';
	}
	?>

	<details class="mc-card" <?php echo $pre_link ? 'open' : ''; ?>>
		<summary><strong><?php esc_html_e( 'Link nur erstellen und selbst weitergeben (ohne E-Mail)', 'multichannel' ); ?></strong></summary>
		<form method="post" action="<?php echo esc_url( $post ); ?>" id="mc-inv-form">
			<input type="hidden" name="action" value="mc_inv_create"><?php wp_nonce_field( 'mc_inv_create' ); ?>
			<p><label><?php esc_html_e( 'Art', 'multichannel' ); ?><br>
				<select name="kind" id="mc-inv-kind"><?php foreach ( $kinds as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $pre_kind, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label></p>
			<p data-k="speaker"><label><?php esc_html_e( 'Speaker aus dem Programm', 'multichannel' ); ?><br>
				<select name="link_id" class="mc-inv-link"><option value="0"><?php esc_html_e( '– neu, nur Name unten –', 'multichannel' ); ?></option>
				<?php foreach ( $speakers as $s ) : ?><option value="<?php echo (int) $s['id']; ?>" <?php selected( MC_Profiles::SPEAKER === $pre_kind ? $pre_link : 0, (int) $s['id'] ); ?>><?php echo esc_html( $s['name'] . ( '' !== $s['company'] ? ' – ' . $s['company'] : '' ) ); ?></option><?php endforeach; ?></select></label></p>
			<p data-k="exhibitor"><label><?php esc_html_e( 'Aussteller aus der Liste', 'multichannel' ); ?><br>
				<select name="link_id" class="mc-inv-link"><option value="0"><?php esc_html_e( '– neu, nur Name unten –', 'multichannel' ); ?></option>
				<?php foreach ( $partners as $p ) : if ( 'exhibitor' !== $p['kind'] ) { continue; } ?><option value="<?php echo (int) $p['id']; ?>" <?php selected( MC_Profiles::EXHIBITOR === $pre_kind ? $pre_link : 0, (int) $p['id'] ); ?>><?php echo esc_html( $p['name'] . ' (' . ( $p['event_year'] ? $p['event_year'] : '–' ) . ')' ); ?></option><?php endforeach; ?></select></label></p>
			<p><label><?php esc_html_e( 'Name (nur wenn kein Eintrag gewählt ist)', 'multichannel' ); ?><br><input type="text" name="name" class="regular-text" maxlength="120"></label></p>
			<p><label><?php esc_html_e( 'E-Mail der Person (optional, für den Versand)', 'multichannel' ); ?><br><input type="email" name="email" class="regular-text"></label></p>
			<p class="description"><?php esc_html_e( 'Der Link ist aktiv, bis er benutzt oder in der Liste ausgeschaltet wird.', 'multichannel' ); ?></p>
			<p><button class="button button-primary"><?php esc_html_e( 'Link erstellen', 'multichannel' ); ?></button></p>
		</form>
	</details>

	<?php if ( ! $is_spk ) { include MC_DIR . 'admin/views/profiles-overview.php'; } ?>


</div>
<style>.mc-inv-modal{position:fixed;inset:0;z-index:100000;background:rgba(var(--mc-dark-rgb,18,17,29),.7);display:flex;align-items:center;justify-content:center;padding:16px}.mc-inv-modal[hidden]{display:none}.mc-inv-win{background:#fff;border-radius:12px;padding:20px 24px;max-width:460px;width:100%}.mc-sw{display:inline-flex;align-items:center;gap:8px;cursor:pointer}.mc-sw input{position:absolute;opacity:0}.mc-sw span{width:42px;height:24px;border-radius:24px;background:#b9b9c6;position:relative;transition:background .2s}.mc-sw span:after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .2s}.mc-sw input:checked+span{background:var(--mc-primary,#D9076D)}.mc-sw input:checked+span:after{transform:translateX(18px)}.mc-sw input:focus-visible+span{outline:2px solid var(--mc-dark,#12111D);outline-offset:2px}.mc-sw em{font-style:normal;min-width:2.5em}</style>
<script>
(function(){
	// Modal Einladen
	var mo=document.getElementById('mc-inv-modal'),op=document.getElementById('mc-inv-open');
	function cl(){mo.hidden=true;}
	var op2=document.getElementById('mc-inv-open2'),K=<?php echo wp_json_encode( $only ); ?>;
	var rk=mo.querySelectorAll('input[name=kind]'),sk=mo.querySelectorAll('select[name=link_id][data-k]'),nb=document.getElementById('mc-inv-newbox'),nm=document.getElementById('mc-inv-name');
	function ksync(){var k='speaker',neu=false;rk.forEach(function(r){if(r.checked){k=r.value;}});
		mo.querySelectorAll('p[data-k]').forEach(function(p){p.style.display=p.getAttribute('data-k')===k?'':'none';});
		sk.forEach(function(x){var on=x.getAttribute('data-k')===k;x.disabled=!on;x.required=on;if(on&&x.value==='0'){neu=true;}});
		nb.hidden=!neu;nm.required=neu;}
	rk.forEach(function(r){r.addEventListener('change',ksync);});sk.forEach(function(x){x.addEventListener('change',ksync);});ksync();
	window.mcInvPick=function(id,name){var x=document.getElementById('mc-inv-link-'+K);x.value=id;if(name){nm.value=name;}ksync();mo.hidden=false;document.getElementById('mc-inv-mail').focus();};
	if(op2){op2.addEventListener('click',function(){mo.hidden=false;document.getElementById('mc-inv-mail').focus();});}
	if(op){op.addEventListener('click',function(){mo.hidden=false;document.getElementById('mc-inv-mail').focus();});document.getElementById('mc-inv-close').addEventListener('click',cl);mo.addEventListener('click',function(e){if(e.target===mo){cl();}});document.addEventListener('keydown',function(e){if(e.key==='Escape'){cl();}});}
	// Einladen aus einer Zeile (Team-Speaker)
	document.querySelectorAll('.mc-inv-row').forEach(function(b){b.addEventListener('click',function(){window.mcInvPick(b.getAttribute('data-link'),b.getAttribute('data-name'));});});
	// Link kopieren
	document.querySelectorAll('.mc-copy').forEach(function(b){b.addEventListener('click',function(){var l=b.getAttribute('data-link');if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(l).then(function(){var t=b.textContent;b.textContent='Kopiert ✓';setTimeout(function(){b.textContent=t;},1800);});}else{window.prompt('Link',l);}});});
	// nur die passende Auswahl zeigen (Speaker oder Aussteller)
	var k=document.getElementById('mc-inv-kind');
	function sw(){document.querySelectorAll('#mc-inv-form p[data-k]').forEach(function(p){var on=p.getAttribute('data-k')===k.value;p.style.display=on?'':'none';p.querySelector('select').disabled=!on;});}
	if(k){k.addEventListener('change',sw);sw();}
})();
</script>
