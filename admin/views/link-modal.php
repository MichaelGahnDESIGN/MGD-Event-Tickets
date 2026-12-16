<?php
// Fenster Konto mit Profil verknüpfen - Vars $t (Listen) $n (Nonce Suche) $back $kind
defined( 'ABSPATH' ) || exit;

$lk_uid = 'users' === $back; // aus Benutzerliste: Konto steht schon fest
?>
<div class="mc-inv-modal" id="mc-lk-modal" hidden>
	<div class="mc-inv-win" role="dialog" aria-modal="true" aria-labelledby="mc-lk-t">
		<h2 id="mc-lk-t"><?php esc_html_e( 'Konto mit Profil verknüpfen', 'multichannel' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mc_link_do"><?php wp_nonce_field( 'mc_link_do' ); ?>
			<input type="hidden" name="back" value="<?php echo esc_attr( $back ); ?>">
			<input type="hidden" name="user_id" id="mc-lk-uid" value="0">
			<input type="hidden" name="pid" id="mc-lk-pid" value="0">
			<p id="mc-lk-prof" hidden><strong><?php esc_html_e( 'Profil:', 'multichannel' ); ?></strong> <span id="mc-lk-pname"></span></p>
			<p><strong><?php esc_html_e( '1. Was ist die Person?', 'multichannel' ); ?></strong><br>
				<label><input type="radio" name="kind" value="speaker" <?php checked( 'exhibitor' !== $kind ); ?>> <?php esc_html_e( 'Speaker', 'multichannel' ); ?></label>
				<label style="margin-left:14px"><input type="radio" name="kind" value="exhibitor" <?php checked( 'exhibitor', $kind ); ?>> <?php esc_html_e( 'Aussteller', 'multichannel' ); ?></label></p>
			<p id="mc-lk-who"><?php if ( $lk_uid ) : ?><strong><?php esc_html_e( 'Konto:', 'multichannel' ); ?></strong> <span id="mc-lk-name"></span>
				<?php else : ?><label><strong><?php esc_html_e( 'Konto (E-Mail tippen, ab 3 Zeichen kommen Vorschläge)', 'multichannel' ); ?></strong><br><input type="email" name="email" id="mc-lk-mail" class="regular-text" list="mc-lk-list" autocomplete="off" required></label><datalist id="mc-lk-list"></datalist><?php endif; ?></p>
			<?php foreach ( $t as $k => $rows ) : ?>
			<p data-k="<?php echo esc_attr( $k ); ?>"><label><strong><?php esc_html_e( '2. Welcher Eintrag?', 'multichannel' ); ?></strong><br>
				<select name="target" class="regular-text" data-k="<?php echo esc_attr( $k ); ?>">
					<option value=""><?php esc_html_e( '– bitte wählen –', 'multichannel' ); ?></option>
					<option value="0"><?php echo esc_html( 'speaker' === $k ? __( '➕ Neuen Speaker anlegen', 'multichannel' ) : __( '➕ Neuen Aussteller anlegen', 'multichannel' ) ); ?></option>
					<?php foreach ( $rows as $r ) : ?><option value="<?php echo (int) $r['id']; ?>" <?php disabled( $r['used'] ); ?>><?php echo esc_html( $r['name'] . ( $r['used'] ? ' – ' . __( 'hat schon ein Konto', 'multichannel' ) : '' ) ); ?></option><?php endforeach; ?>
				</select></label></p>
			<?php endforeach; ?>
			<p id="mc-lk-newbox" hidden><label><?php esc_html_e( 'Name des neuen Eintrags', 'multichannel' ); ?><br><input type="text" name="name" id="mc-lk-newname" class="regular-text" maxlength="120"></label></p>
			<p class="description"><?php esc_html_e( 'Vorhandene Daten des Profils bleiben so, wie sie sind. Es wird nur das Konto angehängt.', 'multichannel' ); ?></p>
			<p><button class="button button-primary"><?php esc_html_e( 'Verknüpfen', 'multichannel' ); ?></button> <button type="button" class="button" id="mc-lk-close"><?php esc_html_e( 'Abbrechen', 'multichannel' ); ?></button></p>
		</form>
	</div>
</div>
<style>.mc-inv-modal{position:fixed;inset:0;z-index:100000;background:rgba(18,17,29,.7);display:flex;align-items:center;justify-content:center;padding:16px}.mc-inv-modal[hidden]{display:none}.mc-inv-win{background:#fff;border-radius:12px;padding:20px 24px;max-width:460px;width:100%}</style>
<script>
(function(){
	var mo=document.getElementById('mc-lk-modal'),cfg=<?php echo wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ), 'n' => $n ) ); ?>;
	var radios=mo.querySelectorAll('input[name=kind]'),sels=mo.querySelectorAll('select[name=target]'),nb=document.getElementById('mc-lk-newbox'),nn=document.getElementById('mc-lk-newname');
	function kind(){var v='speaker';radios.forEach(function(r){if(r.checked){v=r.value;}});return v;}
	var pidEl=document.getElementById('mc-lk-pid'),profBox=document.getElementById('mc-lk-prof');
	function sync(){var k=kind(),neu=false,fix=pidEl.value!=='0';
		profBox.hidden=!fix;
		mo.querySelectorAll('p[data-k]').forEach(function(p){p.style.display=p.getAttribute('data-k')===k?'':'none';});
		sels.forEach(function(s){var on=s.getAttribute('data-k')===k&&!fix;s.disabled=!on;s.required=on;if(on&&s.value==='0'){neu=true;}});
		if(fix){mo.querySelectorAll('p[data-k]').forEach(function(p){p.style.display='none';});radios.forEach(function(r){r.disabled=true;});}
		nb.hidden=!neu;nn.required=neu;if(!neu){nn.value='';}}
	radios.forEach(function(r){r.addEventListener('change',function(){sync();});});
	sels.forEach(function(s){s.addEventListener('change',sync);});
	function open(k,pid,pname){pidEl.value=pid||'0';document.getElementById('mc-lk-pname').textContent=pname||'';if(!pid){radios.forEach(function(r){r.disabled=false;});}if(k){radios.forEach(function(r){r.checked=r.value===k;});}sync();mo.hidden=false;}
	function shut(){mo.hidden=true;}
	document.getElementById('mc-lk-close').addEventListener('click',shut);
	mo.addEventListener('click',function(e){if(e.target===mo){shut();}});
	document.addEventListener('keydown',function(e){if(e.key==='Escape'){shut();}});
	// Benutzerliste: Button pro Konto
	document.querySelectorAll('.mc-link-btn').forEach(function(b){b.addEventListener('click',function(){
		document.getElementById('mc-lk-uid').value=b.getAttribute('data-uid');document.getElementById('mc-lk-name').textContent=b.getAttribute('data-name');
		var has=(b.getAttribute('data-has')||'').split(',');radios.forEach(function(r){r.disabled=has.indexOf(r.value)>-1;});
		var f=null;radios.forEach(function(r){if(!r.disabled&&!f){f=r.value;}});open(f);});});
	// Profilseiten: Buttons (Kopf + Tabelle), per Klick-Weiterleitung weil die Tabelle erst nach dem Skript kommt
	document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.mc-link-open');if(b){open(b.getAttribute('data-kind'),b.getAttribute('data-pid'),b.getAttribute('data-pname'));}});
	// Konten-Vorschläge
	var mi=document.getElementById('mc-lk-mail'),dl=document.getElementById('mc-lk-list'),t;
	if(mi&&dl){mi.addEventListener('input',function(){clearTimeout(t);var v=mi.value.trim();if(v.length<3){dl.innerHTML='';return;}
		t=setTimeout(function(){fetch(cfg.url+'?action=mc_link_users&n='+encodeURIComponent(cfg.n)+'&kind='+kind()+'&q='+encodeURIComponent(v),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){dl.innerHTML='';((j&&j.data)||[]).forEach(function(x){var o=document.createElement('option');o.value=x.mail;o.textContent=x.name;dl.appendChild(o);});}).catch(function(){});},250);});}
})();
</script>
