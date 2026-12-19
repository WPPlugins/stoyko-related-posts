<?php
/**
 * Plugin Name: Stoyko Related Posts
 * Description: Content-based related news carousel, grid and list with local indexing and configurable appearance.
 * Version: 1.1.7
 * Author: Stoyko Yakimov
 * Author URI: https://stoyko.me
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires PHP: 7.4
 * Text Domain: stoyko-related-posts
 */
if (!defined('ABSPATH')) exit;
function stoyko_related_posts_defaults(){return ['layout'=>'carousel','alignment'=>'fill','panel'=>'#ffffff','heading_font'=>30,'heading_color'=>'#15234e','heading'=>__('RELATED POSTS','stoyko-related-posts'),'width'=>'100%','height'=>340,'image'=>190,'font'=>22,'family'=>'inherit','weight'=>500,'bg'=>'#e9e9e9','fg'=>'#15234e','radius'=>24,'gap'=>32,'padding'=>14,'desktop'=>3,'tablet'=>2,'mobile'=>1,'count'=>12,'minimum'=>25,'matches'=>3,'diagnostic_id'=>0,'days'=>0,'dots'=>1,'arrows'=>0,'auto'=>0,'speed'=>5,'append'=>0];}
function stoyko_related_posts_options(){return wp_parse_args(get_option('stoyko_related_posts_options',[]),stoyko_related_posts_defaults());}
function stoyko_related_posts_table(){global $wpdb;return $wpdb->prefix.'stoyko_related_posts_index';}
function stoyko_related_posts_upgrade(){
 global $wpdb;
 if (get_option('stoyko_related_posts_schema_version') === '1') return;
 $old = get_option('srp_options', false); // Legacy option, read only for migration.
 if (false !== $old && false === get_option('stoyko_related_posts_options', false)) add_option('stoyko_related_posts_options', $old);
 $t = stoyko_related_posts_table();
 $legacy = $wpdb->prefix . 'srp_index'; // Legacy table name, used only for migration.
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time schema migration.
 $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($t)));
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time schema migration.
 $old_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($legacy)));
 if ($old_exists === $legacy && $exists !== $t) {
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Preserve existing index by renaming its table.
  $wpdb->query($wpdb->prepare('RENAME TABLE %i TO %i', $legacy, $t));
 }
 require_once ABSPATH.'wp-admin/includes/upgrade.php';
 dbDelta("CREATE TABLE $t (\n post_id bigint(20) unsigned NOT NULL,\n terms longtext NOT NULL,\n PRIMARY KEY  (post_id),\n FULLTEXT KEY terms (terms)\n) ".$wpdb->get_charset_collate().';');
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify schema before marking migration complete.
 if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($t))) !== $t) return;
 wp_clear_scheduled_hook('srp_batch'); // Remove legacy cron event.
 if (!wp_next_scheduled('stoyko_related_posts_batch')) wp_schedule_event(time()+10,'stoyko_related_posts_minute','stoyko_related_posts_batch');
 if (wp_next_scheduled('stoyko_related_posts_batch')) update_option('stoyko_related_posts_schema_version','1');
}
register_activation_hook(__FILE__, 'stoyko_related_posts_activate');
function stoyko_related_posts_activate(){ delete_option('stoyko_related_posts_schema_version'); stoyko_related_posts_upgrade(); }
add_action('init','stoyko_related_posts_upgrade', 5);
add_filter('cron_schedules',function($s){$s['stoyko_related_posts_minute']=['interval'=>60,'display'=>__('Every minute (SRP)','stoyko-related-posts')];return $s;});
register_deactivation_hook(__FILE__,function(){wp_clear_scheduled_hook('stoyko_related_posts_batch');});
function stoyko_related_posts_terms($s){$s=html_entity_decode(wp_strip_all_tags(strip_shortcodes($s)),ENT_QUOTES,'UTF-8');$s=function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);preg_match_all('/[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*/u',$s,$m);$stop=explode(' ','това този тази тези които който която като българия през след пред между неговата неговите беше бяха бъде също още много може има няма към при със или във над под един една едно всички както според the and for with from that this are was were have has will not you your about into');return array_values(array_filter($m[0],function($w)use($stop){return preg_match('/^.{3,40}$/u',$w)&&!in_array($w,$stop,true)&&!ctype_digit($w);}));}
function stoyko_related_posts_vector($p){$body=array_count_values(stoyko_related_posts_terms($p->post_content));foreach(stoyko_related_posts_terms($p->post_title) as $w)$body[$w]=($body[$w]??0)+5;arsort($body);return array_slice($body,0,100,true);}
function stoyko_related_posts_index($id){global $wpdb;$p=get_post($id);$t=stoyko_related_posts_table();if(!$p||$p->post_type!=='post'||$p->post_status!=='publish'||$p->post_password){
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom index mutation; not a cacheable read.
$wpdb->delete($t,['post_id'=>$id]);return;} $v=stoyko_related_posts_vector($p);$terms=[];foreach($v as $w=>$n)$terms[]=trim(str_repeat($w.' ',min(8,$n)));
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom index mutation; not a cacheable read.
$wpdb->replace($t,['post_id'=>$id,'terms'=>implode(' ',$terms)],['%d','%s']);}
add_action('save_post_post',function($id){if(!wp_is_post_revision($id)&&!wp_is_post_autosave($id))stoyko_related_posts_index($id);},20);add_action('before_delete_post',function($id){global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom index mutation; not a cacheable read.
$wpdb->delete(stoyko_related_posts_table(),['post_id'=>$id]);});
add_action('stoyko_related_posts_batch',function(){global $wpdb;$t=stoyko_related_posts_table();
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Background batch must read current missing index rows.
$ids=$wpdb->get_col($wpdb->prepare("SELECT p.ID FROM %i p LEFT JOIN %i i ON p.ID=i.post_id WHERE p.post_type='post' AND p.post_status='publish' AND p.post_password='' AND i.post_id IS NULL ORDER BY p.ID DESC LIMIT 100", $wpdb->posts, $t));foreach($ids as $id)stoyko_related_posts_index($id);});
// Keep the existing FULLTEXT index for candidate retrieval; normalize terms at ranking time.
function stoyko_related_posts_rank_terms($words){
 $stop=explode(' ','съобщи съобщава съобщиха заяви заявиха каза казаха днес вчера утре година години годината време момента новини новина информация публикация публикации агенция медии според обяви посочи добави първи първата втори последния последните страна страната държава държавата български българските българска българската нов нова нови беше бяха които който която това този тези тази неговия техните тяхната тяхното още също');
 $out=[];foreach($words as $w=>$n){if(in_array($w,$stop,true))continue;
 // Conservative Bulgarian definite-article normalization, not full linguistic stemming.
 if(preg_match('/^(.{5,})(ият|ите|ата|ото|ът|ят)$/u',$w,$m))$w=$m[1];
 $out[$w]=min(8,($out[$w]??0)+$n);}
 return $out;
}
function stoyko_related_posts_related($id,$o,$diagnostic=false){global $wpdb;
 $key='stoyko_related_posts_'.md5('1.1.5|'.$id.'|'.get_post_modified_time('U',true,$id).'|'.$o['count'].'|'.$o['minimum'].'|'.$o['matches'].'|'.$o['days']);
 if(!$diagnostic){$cached=get_transient($key);if(is_array($cached))return $cached;}
 $post=get_post($id);if(!$post)return []; $v=stoyko_related_posts_vector($post);if(!$v)return [];
 $words=array_slice(array_keys($v),0,24);$query=implode(' ',$words);$t=stoyko_related_posts_table();$date=$o['days']?gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS*$o['days']):'1000-01-01 00:00:00';
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom FULLTEXT query; ranked results cached in a transient.
 $rows=$wpdb->get_results($wpdb->prepare("SELECT i.post_id,i.terms FROM %i i JOIN %i p ON p.ID=i.post_id WHERE MATCH(i.terms) AGAINST (%s IN NATURAL LANGUAGE MODE) AND i.post_id<>%d AND p.post_status='publish' AND p.post_password='' AND p.post_date_gmt >= %s ORDER BY MATCH(i.terms) AGAINST (%s IN NATURAL LANGUAGE MODE) DESC LIMIT 120",$t,$wpdb->posts,$query,$id,$date,$query));
 $a=stoyko_related_posts_rank_terms($v);$vectors=[];$df=[];foreach($rows as $r){$vec=stoyko_related_posts_rank_terms(array_count_values(explode(' ',$r->terms)));$vectors[$r->post_id]=$vec;foreach($vec as $w=>$n)$df[$w]=($df[$w]??0)+1;}
 $total=count($vectors);$weight=function($w)use($df,$total){return 1+log(($total+1)/(1+($df[$w]??0)));};
 $norm=0;foreach($a as $w=>$n)$norm+=pow($n*$weight($w),2);$scores=[];$details=[];
 foreach($vectors as $pid=>$vec){$dot=0;$bn=0;$shared=[];foreach($vec as $w=>$n){$q=$weight($w);$bn+=pow($n*$q,2);if(isset($a[$w])){$dot+=$a[$w]*$n*$q*$q;$shared[]=$w;}}
 $score=$bn&&$norm?100*$dot/sqrt($bn*$norm):0;
 if($score>=$o['minimum']&&count($shared)>=$o['matches']){$scores[$pid]=$score;$details[$pid]=['score'=>round($score,1),'words'=>$shared];}}
 arsort($scores);$ids=array_slice(array_keys($scores),0,$o['count']);if($diagnostic)return array_intersect_key($details,array_flip($ids));
 set_transient($key,$ids,$ids?HOUR_IN_SECONDS:5*MINUTE_IN_SECONDS);return $ids;
}
add_action('admin_menu',function(){add_options_page('Stoyko Related Posts','Stoyko Related Posts','manage_options','stoyko-related-posts','stoyko_related_posts_admin');});
add_action('admin_init',function(){register_setting('stoyko-related-posts','stoyko_related_posts_options',['sanitize_callback'=>function($in){$out=stoyko_related_posts_defaults();foreach($out as $k=>$v){if(in_array($k,['dots','arrows','auto','append']))$out[$k]=empty($in[$k])?0:1;elseif($k==='alignment')$out[$k]=in_array($in[$k]??'', ['left','center','fill'],true)?$in[$k]:$v;elseif($k==='layout')$out[$k]=in_array($in[$k]??'', ['carousel','grid','list'],true)?$in[$k]:$v;elseif(in_array($k,['bg','fg','panel','heading_color']))$out[$k]=sanitize_hex_color($in[$k]??'')?:$v;elseif($k==='width')$out[$k]=preg_match('/^\d{1,4}(px|%)$/',$in[$k]??'')?$in[$k]:$v;elseif($k==='family')$out[$k]=preg_replace('/[^\p{L}\p{N} ,\-]/u','',$in[$k]??'inherit');elseif(is_int($v)){$limits=['heading_font'=>[10,80],'height'=>[100,1000],'image'=>[50,900],'font'=>[10,80],'weight'=>[100,900],'radius'=>[0,100],'gap'=>[0,150],'padding'=>[0,100],'desktop'=>[1,6],'tablet'=>[1,4],'mobile'=>[1,3],'count'=>[1,40],'minimum'=>[1,100],'matches'=>[1,20],'diagnostic_id'=>[0,PHP_INT_MAX],'days'=>[0,10000],'speed'=>[2,60]];[$lo,$hi]=$limits[$k];$out[$k]=max($lo,min($hi,absint($in[$k]??$v)));}else $out[$k]=sanitize_text_field($in[$k]??$v);}return $out;}]);});
function stoyko_related_posts_index_count(){
 global $wpdb;
 $count = get_transient('stoyko_related_posts_index_count');
 if (false === $count) {
 // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom index; result cached below.
 $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', stoyko_related_posts_table()));
 if (null !== $count) set_transient('stoyko_related_posts_index_count', (int) $count, MINUTE_IN_SECONDS);
 }
 return (int) $count;
}
function stoyko_related_posts_admin(){$o=stoyko_related_posts_options();$labels=['layout'=>__('Layout','stoyko-related-posts'),'alignment'=>__('Grid alignment','stoyko-related-posts'),'panel'=>__('Panel color','stoyko-related-posts'),'heading_font'=>__('Section heading size (px)','stoyko-related-posts'),'heading_color'=>__('Section heading color','stoyko-related-posts'),'heading'=>__('Heading (empty = hidden)','stoyko-related-posts'),'width'=>__('Width (px or %)','stoyko-related-posts'),'height'=>__('Card height (px)','stoyko-related-posts'),'image'=>__('Image height (px)','stoyko-related-posts'),'font'=>__('Font size (px)','stoyko-related-posts'),'family'=>__('Font family (inherit or name)','stoyko-related-posts'),'weight'=>__('Font weight','stoyko-related-posts'),'bg'=>__('Card color','stoyko-related-posts'),'fg'=>__('Text color','stoyko-related-posts'),'radius'=>__('Border radius (px)','stoyko-related-posts'),'gap'=>__('Gap (px)','stoyko-related-posts'),'padding'=>__('Text padding (px)','stoyko-related-posts'),'desktop'=>__('Cards – desktop','stoyko-related-posts'),'tablet'=>__('Cards – tablet','stoyko-related-posts'),'mobile'=>__('Cards – mobile','stoyko-related-posts'),'count'=>__('Result count','stoyko-related-posts'),'minimum'=>__('Minimum similarity (1–100)','stoyko-related-posts'),'matches'=>__('Minimum distinct matching terms','stoyko-related-posts'),'diagnostic_id'=>__('Diagnostics: post ID (0 = disabled)','stoyko-related-posts'),'days'=>__('Age in days (0 = unlimited)','stoyko-related-posts'),'dots'=>__('Dots','stoyko-related-posts'),'arrows'=>__('Arrows','stoyko-related-posts'),'auto'=>__('Autoplay','stoyko-related-posts'),'speed'=>__('Interval (seconds)','stoyko-related-posts'),'append'=>__('Automatically append to posts','stoyko-related-posts')];echo '<div class="wrap"><h1>Stoyko Related Posts</h1><p>Shortcode: <code>[stoyko_related_posts]</code></p><p>'.esc_html(__('Indexed posts:','stoyko-related-posts')).' '.esc_html(stoyko_related_posts_index_count()).' — '.esc_html(__('Up to 100 posts per minute via WP-Cron.','stoyko-related-posts')).'</p><form method="post" action="options.php">';settings_fields('stoyko-related-posts');echo '<table class="form-table">';foreach($labels as $k=>$label){if($k==='alignment'){echo '<tr><th><label for="stoyko-related-posts-alignment">'.esc_html(__('Grid alignment','stoyko-related-posts')).'</label></th><td><select id="stoyko-related-posts-alignment" name="stoyko_related_posts_options[alignment]">';foreach(['left'=>__('Left','stoyko-related-posts'),'center'=>__('Center','stoyko-related-posts'),'fill'=>__('Automatic fill','stoyko-related-posts')] as $value=>$name)echo '<option value="'.esc_attr($value).'" '.selected($o[$k],$value,false).'>'.esc_html($name).'</option>';echo '</select></td></tr>';continue;}if($k==='layout'){echo '<tr><th><label for="stoyko-related-posts-layout">'.esc_html(__('Layout','stoyko-related-posts')).'</label></th><td><select id="stoyko-related-posts-layout" name="stoyko_related_posts_options[layout]">';foreach(['carousel'=>__('Carousel','stoyko-related-posts'),'grid'=>__('Grid','stoyko-related-posts'),'list'=>__('List','stoyko-related-posts')] as $value=>$name)echo '<option value="'.esc_attr($value).'" '.selected($o[$k],$value,false).'>'.esc_html($name).'</option>';echo '</select></td></tr>';continue;}$type=in_array($k,['dots','arrows','auto','append'])?'checkbox':(in_array($k,['bg','fg','panel','heading_color'])?'color':(is_int($o[$k])?'number':'text'));echo '<tr><th><label for="stoyko-related-posts-'.esc_attr($k).'">'.esc_html($label).'</label></th><td><input id="stoyko-related-posts-'.esc_attr($k).'" name="stoyko_related_posts_options['.esc_attr($k).']" type="'.esc_attr($type).'" value="'.esc_attr($type==='checkbox'?1:$o[$k]).'" '.($type==='checkbox'?checked($o[$k],1,false):'').'></td></tr>';}echo '</table>';submit_button();echo '</form>';if(current_user_can('manage_options')&&$o['diagnostic_id']){ $source=get_post($o['diagnostic_id']);if($source&&$source->post_type==='post'&&$source->post_status==='publish'&&!$source->post_password){echo '<h2>'.esc_html(__('Similarity diagnostics','stoyko-related-posts')).'</h2><p>'.esc_html(get_the_title($source)).'</p>'; $results=stoyko_related_posts_related($source->ID,$o,true);foreach($results as $pid=>$detail){echo '<p><strong>'.esc_html(get_the_title($pid)).'</strong> — '.esc_html($detail['score']).'/100: '.esc_html(implode(', ',$detail['words'])).'</p>';}if(!$results)echo '<p>'.esc_html(__('No results with the current settings.','stoyko-related-posts')).'</p>';}}echo '</div>';}
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('stoyko-related-posts',plugins_url('front.css',__FILE__),[],'1.1.7');wp_enqueue_script('stoyko-related-posts',plugins_url('front.js',__FILE__),[],'1.1.7',true);wp_localize_script('stoyko-related-posts','stoykoRelatedPostsL10n',[
    // translators: %d is the slide number.
    'slide'=>__('Slide %d','stoyko-related-posts'),'pause'=>__('Pause autoplay','stoyko-related-posts'),'resume'=>__('Resume autoplay','stoyko-related-posts')]);});
function stoyko_related_posts_render(){if(!is_singular('post'))return ''; $o=stoyko_related_posts_options();$ids=stoyko_related_posts_related(get_queried_object_id(),$o);if(!$ids)return ''; $ids=array_values(array_filter($ids,function($id){$p=get_post($id);return $p&&$p->post_status==='publish'&&$p->post_type==='post'&&!$p->post_password;}));if(!$ids)return ''; $style='--stoyko-related-posts-found:'.count($ids).';';foreach(['panel','heading_font','heading_color','width','height','image','font','family','weight','bg','fg','radius','gap','padding','desktop','tablet','mobile'] as $k)$style.='--stoyko-related-posts-'.$k.':'.$o[$k].(in_array($k,['heading_font','height','image','font','radius','gap','padding'])?'px':'').';';ob_start();echo '<section class="stoyko-related-posts stoyko-related-posts-'.esc_attr($o['layout']).' stoyko-related-posts-align-'.esc_attr($o['alignment']).'" style="'.esc_attr($style).'" data-auto="'.esc_attr($o['auto']?$o['speed']:0).'">';if($o['heading']!=='')echo '<h2>'.esc_html($o['heading']).'</h2>';echo '<div class="stoyko-related-posts-track" tabindex="0" aria-label="'.esc_attr($o['heading']?:__('Related posts','stoyko-related-posts')).'">';foreach($ids as $id){$p=get_post($id);if(!$p||$p->post_status!=='publish'||$p->post_password)continue;echo '<a class="stoyko-related-posts-card" href="'.esc_url(get_permalink($id)).'">';if(has_post_thumbnail($id))echo wp_kses_post(get_the_post_thumbnail($id,'medium_large',['loading'=>'lazy','alt'=>'']));else echo '<span class="stoyko-related-posts-placeholder"></span>';echo '<span class="stoyko-related-posts-title">'.esc_html(get_the_title($id)).'</span></a>';}echo '</div>';if($o['layout']!=='carousel'){echo '</section>';return ob_get_clean();}echo '<div class="stoyko-related-posts-controls">';if($o['arrows'])echo '<button type="button" class="stoyko-related-posts-prev" aria-label="'.esc_attr__('Previous','stoyko-related-posts'). '">‹</button>';if($o['dots'])echo '<div class="stoyko-related-posts-dots"></div>';if($o['arrows'])echo '<button type="button" class="stoyko-related-posts-next" aria-label="'.esc_attr__('Next','stoyko-related-posts'). '">›</button>';if($o['auto'])echo '<button type="button" class="stoyko-related-posts-pause" aria-label="'.esc_attr__('Pause autoplay','stoyko-related-posts'). '">Ⅱ</button>';echo '</div></section>';return ob_get_clean();}
add_shortcode('stoyko_related_posts','stoyko_related_posts_render');add_filter('the_content',function($c){return stoyko_related_posts_options()['append']&&is_singular('post')&&in_the_loop()&&is_main_query()&&!has_shortcode($c,'stoyko_related_posts')?$c.stoyko_related_posts_render():$c;},30);
add_action('elementor/widgets/register',function($manager){if(!class_exists('\\Elementor\\Widget_Base'))return;require_once __DIR__.'/widget.php';$manager->register(new Stoyko_Related_Posts_Widget());});
