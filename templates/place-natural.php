<?php
/**
 * HT Neon – "therapy + county" pages (/therapies/…): one county page, one therapy's county list, or the hub.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$htn_c        = htn_places_context();
$htn_counties = htn_places_counties();
$htn_join     = htn_join_url();
$htn_img      = HTN_URL . 'assets/img/natural/';

$htn_crumbs = array( array( 'Home', home_url( '/' ) ), array( 'Therapies by County', htn_places_url() ) );
if ( ! empty( $htn_c['key'] ) ) {
	$htn_crumbs[] = array( $htn_c['label'], htn_places_url( $htn_c['key'] ) );
}
if ( ! empty( $htn_c['county'] ) ) {
	$htn_crumbs[] = array( $htn_c['cname'], $htn_c['url'] );
}

$htn_points = array();
if ( ! empty( $htn_c['items'] ) ) {
	foreach ( $htn_c['items'] as $htn_it ) {
		if ( $htn_it['geo'] && $htn_it['geo'][0] > 51.2 && $htn_it['geo'][0] < 55.6 && $htn_it['geo'][1] > -10.8 && $htn_it['geo'][1] < -5.2 ) {
			$htn_points[] = array( $htn_it['geo'][0], $htn_it['geo'][1], $htn_it['title'], $htn_it['link'] );
		}
	}
}

$htn_chip = function ( $label, $url, $n = null ) {
	return '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . ( null !== $n ? ' <span>' . (int) $n . '</span>' : '' ) . '</a></li>';
};

get_header();
?>
<main class="htn-main htn-main--natural htn-plpage" id="htn-main">

	<section class="htn-plhero">
		<div class="htn-wrap">
			<nav class="htn-plcrumbs" aria-label="Breadcrumb">
				<ol>
					<?php foreach ( $htn_crumbs as $htn_n => $htn_cr ) : ?>
						<li><?php if ( $htn_n < count( $htn_crumbs ) - 1 ) : ?><a href="<?php echo esc_url( $htn_cr[1] ); ?>"><?php echo esc_html( $htn_cr[0] ); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html( $htn_cr[0] ); ?></span><?php endif; ?></li>
					<?php endforeach; ?>
				</ol>
			</nav>
			<p class="htn-nkicker"><?php echo esc_html( 'page' === $htn_c['type'] ? 'County ' . $htn_c['cname'] : 'Holistic Therapists Ireland' ); ?></p>
			<h1 class="htn-plhero__title htn-h1-keep"><?php echo esc_html( $htn_c['h1'] ); ?></h1>
			<?php if ( 'page' === $htn_c['type'] ) : ?>
				<?php foreach ( $htn_c['intro'] as $htn_p ) : ?>
					<p class="htn-plhero__lead"><?php echo esc_html( $htn_p ); ?></p>
				<?php endforeach; ?>
				<div class="htn-plhero__actions">
					<a class="htn-nbtn" href="#htn-pllist">See all <?php echo (int) count( $htn_c['items'] ); ?> practitioners</a>
					<a class="htn-nbtn htn-nbtn--ghost" href="<?php echo esc_url( $htn_join ); ?>">List your practice</a>
				</div>
			<?php elseif ( 'therapy' === $htn_c['type'] ) : ?>
				<p class="htn-plhero__lead"><?php echo esc_html( $htn_c['desc'] ); ?></p>
			<?php else : ?>
				<p class="htn-plhero__lead">Find holistic therapists near you. Choose a county and a therapy to see local practitioners, compare their services and contact them directly.</p>
			<?php endif; ?>
		</div>
	</section>

	<div class="htn-plbody">
		<div class="htn-wrap">

		<?php if ( 'page' === $htn_c['type'] ) : ?>

			<?php if ( count( $htn_points ) >= 2 ) : ?>
				<div class="htn-plmap" id="htn-plmap" role="img" aria-label="<?php echo esc_attr( 'Map of ' . $htn_c['h1'] ); ?>" data-points="<?php echo esc_attr( wp_json_encode( $htn_points ) ); ?>"></div>
			<?php endif; ?>

			<section id="htn-pllist" aria-labelledby="htn-pllist-title">
				<h2 id="htn-pllist-title" class="htn-pltitle"><?php echo esc_html( $htn_c['label'] . ' practitioners in ' . $htn_c['cname'] ); ?></h2>
				<ul class="htn-ngrid htn-ngrid--4 htn-plgrid">
					<?php foreach ( $htn_c['items'] as $htn_n => $htn_it ) : ?>
						<?php $htn_src = $htn_it['img'] ? $htn_it['img'] : htn_listing_monogram_uri( $htn_it['title'] ); ?>
						<li<?php echo $htn_n >= 24 ? ' class="htn-plmore" hidden' : ''; ?>>
							<a class="htn-ncard" href="<?php echo esc_url( $htn_it['link'] ); ?>">
								<span class="htn-ncard__img"><img src="<?php echo 0 === strpos( $htn_src, 'data:image/svg+xml;base64,' ) ? esc_attr( $htn_src ) : esc_url( $htn_src ); ?>" alt="<?php echo esc_attr( $htn_it['title'] ); ?>" loading="lazy"></span>
								<span class="htn-ncard__body">
									<span class="htn-ncard__title"><?php echo esc_html( $htn_it['title'] ); ?></span>
									<span class="htn-ncard__meta"><?php echo esc_html( $htn_it['cat'] ? $htn_it['cat'] : $htn_c['label'] ); ?> &bull; <?php echo esc_html( $htn_it['town'] ? $htn_it['town'] : $htn_c['cname'] ); ?></span>
									<span class="htn-ncard__more">View profile <?php echo htn_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( count( $htn_c['items'] ) > 24 ) : ?>
					<p class="htn-plshow"><button type="button" class="htn-nbtn htn-nbtn--ghost" id="htn-plshow">Show all <?php echo (int) count( $htn_c['items'] ); ?></button></p>
				<?php endif; ?>
			</section>

			<div class="htn-plrelated">
				<?php if ( ! empty( $htn_c['nearby'] ) ) : ?>
					<section class="htn-plchips">
						<h2><?php echo esc_html( $htn_c['label'] . ' in nearby counties' ); ?></h2>
						<ul>
							<?php
							foreach ( $htn_c['nearby'] as $htn_cc => $htn_cn ) {
								echo $htn_chip( $htn_counties[ $htn_cc ], htn_places_url( $htn_c['key'], $htn_cc ), $htn_cn ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							echo $htn_chip( 'All counties', htn_places_url( $htn_c['key'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
							?>
						</ul>
					</section>
				<?php endif; ?>
				<?php if ( ! empty( $htn_c['others'] ) ) : ?>
					<section class="htn-plchips">
						<h2><?php echo esc_html( 'Other therapies in ' . $htn_c['cname'] ); ?></h2>
						<ul>
							<?php
							foreach ( $htn_c['others'] as $htn_k => $htn_kn ) {
								echo $htn_chip( htn_places_name( $htn_k ), htn_places_url( $htn_k, $htn_c['county'] ), $htn_kn ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							if ( $htn_c['loc_link'] ) {
								echo $htn_chip( 'All practitioners in ' . $htn_c['cname'], $htn_c['loc_link'] ); // phpcs:ignore WordPress.Security.EscapeOutput
							}
							?>
						</ul>
					</section>
				<?php endif; ?>
				<?php if ( $htn_c['cat_link'] ) : ?>
					<p class="htn-plall"><a href="<?php echo esc_url( $htn_c['cat_link'] ); ?>"><?php echo esc_html( 'All ' . $htn_c['label'] . ' practitioners in Ireland' ); ?> <?php echo htn_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
				<?php endif; ?>
			</div>

		<?php elseif ( 'therapy' === $htn_c['type'] ) : ?>

			<section class="htn-plchips htn-plchips--big">
				<h2>Choose a county</h2>
				<ul>
					<?php
					foreach ( $htn_c['list'] as $htn_cc => $htn_cn ) {
						echo $htn_chip( $htn_c['label'] . ' in ' . $htn_counties[ $htn_cc ], htn_places_url( $htn_c['key'], $htn_cc ), $htn_cn ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</ul>
			</section>
			<?php if ( $htn_c['cat_link'] ) : ?>
				<p class="htn-plall"><a href="<?php echo esc_url( $htn_c['cat_link'] ); ?>"><?php echo esc_html( 'All ' . $htn_c['label'] . ' practitioners in Ireland' ); ?> <?php echo htn_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
			<?php endif; ?>

		<?php else : ?>

			<?php foreach ( $htn_c['by_county'] as $htn_cc => $htn_ks ) : ?>
				<section class="htn-plchips">
					<h2><?php echo esc_html( $htn_counties[ $htn_cc ] ); ?></h2>
					<ul>
						<?php
						foreach ( $htn_ks as $htn_k => $htn_kn ) {
							echo $htn_chip( htn_places_name( $htn_k ), htn_places_url( $htn_k, $htn_cc ), $htn_kn ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
					</ul>
				</section>
			<?php endforeach; ?>

		<?php endif; ?>

		</div>
	</div>

</main>
<script>
(function(){
	var b=document.getElementById('htn-plshow');
	if(b){b.addEventListener('click',function(){document.querySelectorAll('.htn-plmore').forEach(function(li){li.hidden=false;});b.parentNode.remove();});}
	var m=document.getElementById('htn-plmap');
	function go(){
		if(!m||!window.L){return;}
		var pts=[];try{pts=JSON.parse(m.getAttribute('data-points')||'[]');}catch(e){}
		if(!pts.length){m.remove();return;}
		L.Icon.Default.imagePath=<?php echo wp_json_encode( HTN_URL . 'assets/vendor/leaflet/images/' ); ?>;
		var map=L.map(m,{scrollWheelZoom:false});
		L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'}).addTo(map);
		var g=[];
		pts.forEach(function(p){
			var a=document.createElement('a');a.href=p[3];a.textContent=p[2];
			L.marker([p[0],p[1]]).addTo(map).bindPopup(a);g.push([p[0],p[1]]);
		});
		map.fitBounds(g,{padding:[30,30],maxZoom:13});
	}
	if(document.readyState==='complete'){go();}else{window.addEventListener('load',go);}
})();
</script>
<?php
get_footer();
