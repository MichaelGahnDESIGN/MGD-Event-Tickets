<?php
// Badge Vorlage - eine Zeile/Feld im Editor (Vars $i $e $types)
defined( 'ABSPATH' ) || exit;
$n = 'el[' . $i . ']';
?>
<tr class="mc-el">
	<td><select name="<?php echo esc_attr( $n ); ?>[type]" data-live><?php foreach ( $types as $k => $lbl ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $e['type'], $k ); ?>><?php echo esc_html( $lbl ); ?></option><?php endforeach; ?></select></td>
	<?php foreach ( array( 'x', 'y', 'w', 'h', 'size' ) as $f ) : ?>
		<td><input type="text" class="mc-n" name="<?php echo esc_attr( $n . '[' . $f . ']' ); ?>" value="<?php echo esc_attr( (float) $e[ $f ] ); ?>" data-live></td>
	<?php endforeach; ?>
	<td><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[bold]" value="1" <?php checked( ! empty( $e['bold'] ) ); ?> data-live></td>
	<td><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[upper]" value="1" <?php checked( ! empty( $e['upper'] ) ); ?> data-live></td>
	<td><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[wrap]" value="1" <?php checked( ! empty( $e['wrap'] ) ); ?> data-live></td>
	<td><select name="<?php echo esc_attr( $n ); ?>[align]" data-live><?php foreach ( array( 'left' => '◀', 'center' => '●', 'right' => '▶' ) as $k => $lbl ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $e['align'], $k ); ?>><?php echo esc_html( $lbl ); ?></option><?php endforeach; ?></select></td>
	<td><input type="color" name="<?php echo esc_attr( $n ); ?>[color]" value="<?php echo esc_attr( $e['color'] ); ?>" data-live></td>
	<td><input type="text" name="<?php echo esc_attr( $n ); ?>[text]" value="<?php echo esc_attr( $e['text'] ); ?>" data-live></td>
	<td><button type="button" class="button mc-del-el" aria-label="<?php esc_attr_e( 'Feld entfernen', 'multichannel' ); ?>">✕</button></td>
</tr>
