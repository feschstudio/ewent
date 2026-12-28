<?php
/** Rechnung im ewent.-Look (Marke „Donau“). Eine Bestellung hat bei ewent. immer genau eine Position. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$o    = $this->order;
$eur  = function ( $v ) { return '€ ' . number_format( (float) $v, 2, ',', '.' ); };
$de   = function ( $d ) { return implode( '.', array_reverse( explode( '-', $d ) ) ); };
$tax  = (float) $o->get_total_tax();
$satz = 20;
foreach ( $o->get_taxes() as $t ) {
	$satz = (float) $t->get_rate_percent() ?: $satz;
}
$paid = $o->get_date_paid();
$tag  = $paid ? wp_date( 'Y-m-d', $paid->getTimestamp() ) : wp_date( 'Y-m-d', $o->get_date_created()->getTimestamp() );
?>
<div class="r logo"><img src="<?php echo esc_attr( __DIR__ ); ?>/logo.png" alt="ewent."></div>
<div class="sky"><img src="<?php echo esc_attr( __DIR__ ); ?>/skyline.png" alt=""></div>
<div class="r">
<table class="kopf"><tr>
	<td class="an"><?php $this->billing_address(); ?></td>
	<td><h1>Rechnung</h1>
		<table class="d" style="margin-top:5mm">
			<tr><td class="l">Nummer</td><td><b><?php $this->number( $this->get_type() ); ?></b></td></tr>
			<tr><td class="l">Datum</td><td><?php $rd = $this->get_date( $this->get_type() ); echo esc_html( $rd ? wp_date( 'd.m.Y', $rd->getTimestamp() ) : $de( $tag ) ); ?></td></tr>
			<tr><td class="l">Bestellung</td><td><?php echo esc_html( $o->get_order_number() ); ?></td></tr>
		</table></td>
</tr></table>

<table class="pos">
	<tr><th>Leistung</th><th class="re">Netto</th></tr>
	<?php foreach ( $o->get_items() as $iid => $it ) :
		// Frisch lesen: Das Paket wird erst kurz vor dem Mail mit der Rechnung freigeschaltet.
		$m    = function ( $k ) use ( $iid ) { return (string) wc_get_order_item_meta( $iid, $k, true ); };
		$eid  = (int) $m( '_ewent_event' );
		$von  = $tag;
		$bis  = '';
		if ( $eid && function_exists( 'ewent_get_dates' ) ) {
			$d   = ewent_get_dates( $eid );
			$bis = $d ? end( $d )[0] : '';
		} elseif ( $m( 'Aktiv bis' ) ) {
			$bis = implode( '-', array_reverse( explode( '.', $m( 'Aktiv bis' ) ) ) );
			$von = ewent_lok_plus( $bis, '-' . (int) $m( '_ewent_tage' ) . ' days' );
		}
		?>
	<tr><td><b><?php echo esc_html( $it->get_name() ); ?></b>
		<?php foreach ( array( 'Event', 'Lokal' ) as $k ) : if ( $m( $k ) ) : ?><br><?php echo esc_html( $k . ': ' . html_entity_decode( $m( $k ), ENT_QUOTES, 'UTF-8' ) ); ?><?php endif; endforeach; ?>
		<br><span class="n"><?php echo esc_html( $bis > $von ? 'Zeitraum: ' . $de( $von ) . ' bis ' . $de( $bis ) : 'Leistungsdatum: ' . $de( $von ) ); ?></span></td>
		<td class="re"><?php echo esc_html( $eur( $it->get_total() ) ); ?></td></tr>
	<?php endforeach; ?>
</table>
<table class="sum">
	<tr><td class="l">Netto</td><td class="re"><?php echo esc_html( $eur( $o->get_total() - $tax ) ); ?></td></tr>
	<tr><td class="l"><?php echo esc_html( rtrim( rtrim( number_format( $satz, 1, ',', '' ), '0' ), ',' ) ); ?> % USt</td><td class="re"><?php echo esc_html( $eur( $tax ) ); ?></td></tr>
	<tr class="g"><td>Gesamt</td><td class="re"><?php echo esc_html( $eur( $o->get_total() ) ); ?></td></tr>
</table>
<?php if ( $paid ) : ?><div class="bez"><b>Schon bezahlt</b> am <?php echo esc_html( $de( $tag ) . ( $o->get_payment_method_title() ? ', ' . $o->get_payment_method_title() : '' ) ); ?>. Du musst nichts mehr überweisen.</div><?php endif; ?>
</div>
<table class="fuss"><tr>
	<td><?php echo wp_kses_post( str_replace( ', Jeremias', '<br>Jeremias', $this->get_shop_name() ) ); ?><br>Einzelunternehmer</td>
	<td style="padding-left:6mm">Wienerstraße 55/3<br>3511 Furth bei Göttweig<br>Österreich</td>
	<td style="padding-left:6mm">UID ATU75882608<br>info@ewent.at<br>ewent.at</td>
</tr></table>
