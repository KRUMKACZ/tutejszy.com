<?php
declare(strict_types=1);

const J_STATES=['draft'=>'Szkic','published'=>'Opublikowany','scheduled'=>'Zaplanowany','archive'=>'Archiwum'];
const J_TYPES=['text'=>'Tekst','h2'=>'Nagłówek H2','h3'=>'Nagłówek H3','image'=>'Zdjęcie','gallery'=>'Galeria','list'=>'Lista','ordered'=>'Lista numerowana','tip'=>'Wskazówka','warning'=>'Uwaga','quote'=>'Cytat','product'=>'Produkt','video'=>'Film','compare'=>'Porównanie'];
function jQuery(string $sql,array $args=[]): PDOStatement {
    $q=db()->prepare($sql);
    $q->execute($args);
    return $q;
}
function jInit(): void {
    static $ready=false;
    if ($ready) return;
    $pdo=db();
    if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='journal_posts'")->fetchColumn()) {
        $pdo->beginTransaction();
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS journal_categories (slug TEXT PRIMARY KEY,label TEXT NOT NULL);
                CREATE TABLE IF NOT EXISTS journal_posts (id INTEGER PRIMARY KEY, payload TEXT NOT NULL, version INTEGER DEFAULT 1, views INTEGER DEFAULT 0);
                CREATE TABLE IF NOT EXISTS journal_urls (slug TEXT PRIMARY KEY, post INTEGER NOT NULL);
                CREATE TABLE IF NOT EXISTS journal_revisions (id INTEGER PRIMARY KEY, post INTEGER, stamp INTEGER, payload TEXT);
                CREATE INDEX IF NOT EXISTS journal_history ON journal_revisions(post,id);
                CREATE TABLE IF NOT EXISTS journal_recovery (post INTEGER PRIMARY KEY,payload TEXT NOT NULL)');
            foreach(['pielegnacja-skory'=>'Pielęgnacja skóry','materialy'=>'Materiały','warsztat'=>'Warsztat','poradnik'=>'Poradnik','historie'=>'Historie z pracowni'] as $slug=>$label)
                jQuery('INSERT OR IGNORE INTO journal_categories VALUES(?,?)',[$slug,$label]);
            foreach(json_decode(file_get_contents(ROOT.'/storage/data/journal.json'),true,512,JSON_THROW_ON_ERROR) as $i=>$p) {
                jQuery('INSERT OR IGNORE INTO journal_posts(id,payload) VALUES(?,?)',[$i+1,json_encode($p,JSON_THROW_ON_ERROR)]);
                jQuery('INSERT OR IGNORE INTO journal_urls VALUES(?,?)',[$p['slug'],$i+1]);
            }
            $pdo->commit();
        } catch(Throwable $e) { $pdo->rollBack(); throw $e; }
    }
    $ready=true;
}
function jCategories(): array {
    jInit();
    return jQuery('SELECT slug,label FROM journal_categories ORDER BY rowid')->fetchAll(PDO::FETCH_KEY_PAIR);
}
function jPosts(bool $all=false,bool $withTrash=false): array {
    jInit();
    $posts=[];
    foreach(jQuery('SELECT * FROM journal_posts ORDER BY id DESC') as $row) {
        $p=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        if (!empty($p['trashedAt']) && !$withTrash) continue;
        if ($p['state']==='scheduled' && $p['date']<=time()) $p['state']='published';
        if (!$all && $p['state']!=='published') continue;
        $posts[$row['id']]=$p+['id'=>(int)$row['id'],'version'=>(int)$row['version'],'views'=>(int)$row['views']];
    }
    uasort($posts,static fn($a,$b)=>$b['date']<=>$a['date']);
    return $posts;
}
function jDate(int $stamp,string $format='d.m.Y'): string {
    return (new DateTimeImmutable('@'.$stamp))->setTimezone(new DateTimeZone('Europe/Warsaw'))->format($format);
}
function jImages(): array {
    return array_merge(mediaLibrary(),array_map(fn($i)=>'/assets/images/journal/'.$i.'.webp',range(0,9)),STOCK);
}
function jUsed(): array {
    jInit();
    $used=[];
    foreach(jQuery('SELECT payload FROM journal_posts UNION ALL SELECT payload FROM journal_revisions UNION ALL SELECT payload FROM journal_recovery') as $row) {
        $data=json_decode($row['payload'],true);
        array_walk_recursive($data,static function($v) use (&$used){
            if (is_string($v) && str_starts_with($v,'/media/')) $used[]=$v;
        });
    }
    return $used;
}
function jSlug(string $text): string {
    $text=strtr($text,['ą'=>'a','ć'=>'c','ę'=>'e','ł'=>'l','ń'=>'n','ó'=>'o','ś'=>'s','ź'=>'z','ż'=>'z','Ą'=>'a','Ć'=>'c','Ę'=>'e','Ł'=>'l','Ń'=>'n','Ó'=>'o','Ś'=>'s','Ź'=>'z','Ż'=>'z']);
    return trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower($text)),0,110),'-');
}
function jCheck(bool $valid,string $message='Sprawdź dane wpisu.'): void {
    if (!$valid) throw new InvalidArgumentException($message);
}
function jClean(array $d,int $id): array {
    $p=[];
    foreach(['title'=>260,'excerpt'=>1200,'slug'=>120,'category'=>110,'cover'=>250,'alt'=>400,'state'=>20,'when'=>20,'seoTitle'=>300,'seoDescription'=>700,'seoImage'=>250] as $key=>$limit) {
        $v=$d[$key]??'';
        jCheck(is_string($v) && strlen($v)<=$limit);
        $p[$key]=trim($v);
    }
    $p['slug']=jSlug($p['slug']?:$p['title']);
    jCheck($p['title']!=='' && $p['slug']!=='' && $p['slug']!=='kategoria','Podaj tytuł i poprawny adres.');
    jCheck(!jQuery('SELECT 1 FROM journal_urls WHERE slug=? AND post<>?',[$p['slug'],$id])->fetchColumn(),'Ten adres jest zajęty. Zmień adres wpisu.');
    jCheck(isset(jCategories()[$p['category']],J_STATES[$p['state']]));
    $images=jImages();
    jCheck(in_array($p['cover'],$images,true),'Wybierz okładkę.');
    jCheck(!$p['seoImage'] || in_array($p['seoImage'],$images,true));
    $p['noindex']=!empty($d['noindex']);
    $date=$p['when']!==''?DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$p['when'],new DateTimeZone('Europe/Warsaw')):null;
    jCheck(!$p['when'] || ($date && $date->format('Y-m-d\TH:i')===$p['when']),'Sprawdź datę publikacji.');
    $p['date']=$date?$date->getTimestamp():($p['state']==='draft'?0:time());
    unset($p['when']);
    if ($p['state']==='scheduled') jCheck($p['date']>time(),'Wybierz przyszły termin.');
    if ($p['state']==='published') jCheck($p['date']<=time(),'Wybierz status Zaplanowany dla przyszłej daty.');
    $p['featured']=!empty($d['featured']);
    $p['home']=!empty($d['home']);
    $products=array_column(catalog(true),'slug');
    $posts=jPosts(true,true);
    foreach(['products','related'] as $field) {
        jCheck(is_array($d[$field]??null));
        $p[$field]=[];
        foreach($d[$field] as $v) {
            jCheck(is_string($v) && ($field==='products'?in_array($v,$products,true):(isset($posts[$v]) && (int)$v!==$id)));
            $p[$field][]=$v;
        }
    }
    jCheck(is_array($d['blocks']??null) && count($d['blocks'])<=100);
    $p['blocks']=[];
    foreach($d['blocks'] as $b) {
        jCheck(is_array($b) && is_string($b['type']??null) && isset(J_TYPES[$b['type']]));
        $type=$b['type'];
        $text=$b['text']??'';
        $files=$b['files']??[];
        jCheck(is_string($text) && strlen($text)<=20000 && is_array($files) && count($files)<=12);
        foreach($files as $file) jCheck(in_array($file,$images,true),'Zdjęcie niedostępne.');
        if (in_array($type,['gallery','image','compare'],true)) {
            jCheck($type==='gallery'?count($files)>0:count($files)===($type==='image'?1:2),'Uzupełnij zdjęcia w bloku.');
        } elseif ($type==='product') jCheck(in_array($text,$products,true),'Wybierz produkt.');
        elseif ($type==='video') jCheck(preg_match('~^/assets/video/[\w-]+\.mp4$~D',$text)===1 && is_file(ROOT.'/public'.$text),'Wybierz istniejący film MP4.');
        elseif (trim($text)==='') continue;
        $p['blocks'][]=['type'=>$type,'text'=>$text,'files'=>array_values($files)];
    }
    if (in_array($p['state'],['published','scheduled'],true)) jCheck($p['excerpt']!=='' && $p['alt']!=='' && !empty($p['blocks']),'Uzupełnij zajawkę, opis okładki i treść.');
    return $p;
}
function jUpdate(int $id,array $p,bool $revision=true): void {
    unset($p['id'],$p['version'],$p['views']);
    if ($revision) {
        jQuery('INSERT INTO journal_revisions(post,stamp,payload) SELECT id,?,payload FROM journal_posts WHERE id=?',[time(),$id]);
        jQuery('DELETE FROM journal_revisions WHERE post=? AND id NOT IN (SELECT id FROM journal_revisions WHERE post=? ORDER BY id DESC LIMIT 20)',[$id,$id]);
    }
    jQuery('UPDATE journal_posts SET payload=?,version=version+1 WHERE id=?',[json_encode($p,JSON_THROW_ON_ERROR),$id]);
}

function jBatch(): void {
    $items=json_decode(input('items'),true,8);
    $op=input('operation');
    jCheck(is_array($items) && $items && count($items)<=1000);
    jCheck(in_array($op,['trash','restore','purge','archive','publish','category'],true));
    jCheck($op!=='purge' || input('confirm')==='USUN');
    db()->beginTransaction();
    $posts=jPosts(true,true);
    foreach ($items as $id=>$version) {
        $p=$posts[$id]??null;
        jCheck(is_int($id) && $p && $p['version']===$version,'Lista wpisów się zmieniła. Odśwież panel.');
        jCheck(!empty($p['trashedAt'])===in_array($op,['restore','purge'],true),'Sprawdź status wpisu.');
        if ($op==='purge') {
            jQuery('DELETE FROM journal_urls WHERE post=?',[$id]);
            jQuery('DELETE FROM journal_recovery WHERE post=?',[$id]);
            jQuery('DELETE FROM journal_revisions WHERE post=?',[$id]);
            jQuery('DELETE FROM journal_posts WHERE id=?',[$id]);
            continue;
        }
        if ($op==='trash') {
            $p['trashedAt']=time();
        } elseif ($op==='restore') {
            unset($p['trashedAt']);
            $p['state']='draft';
            $p['date']=0;
        } elseif ($op==='category') {
            jCheck(isset(jCategories()[input('category')]));
            $p['category']=input('category');
        } elseif ($op==='publish') {
            if ($p['state']==='published') continue;
            $p['state']='published';
            $p['when']='';
            $p=jClean($p,$id);
        } else {
            $p['state']='archive';
        }
        jUpdate($id,$p,!in_array($op,['trash','restore'],true));
    }
    if ($op==='purge') {
        foreach ($posts as $id=>$p) {
            if (isset($items[$id])) continue;
            $remaining=array_values(array_diff($p['related']??[],array_keys($items)));
            if ($remaining!==($p['related']??[])) {
                $p['related']=$remaining;
                jUpdate($id,$p,false);
            }
        }
    }
    db()->commit();
}

function jAdmin(string $action): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        jInit();
        $id=(int)input('id');
        $post=jPosts(true)[$id]??null;
        jCheck(!$id || $post!==null);
        $result=[];
        if ($action==='journal-batch') {
            jBatch();
        } elseif ($action==='journal-upload') {
            $result['url']=uploadImage('photo');
            jCheck((bool)$result['url'],'Wybierz zdjęcie.');
        } elseif ($action==='journal-category') {
            $name=studioText('label',100);
            $key=input('category')?:jSlug($name);
            jCheck($key!=='' && $name!=='' && $key===jSlug($key));
            if (!input('category')) jCheck(!isset(jCategories()[$key]),'Kategoria już istnieje.');
            jQuery('INSERT OR REPLACE INTO journal_categories VALUES(?,?)',[$key,$name]);
        } elseif ($action==='journal-home') {
            jQuery("INSERT OR REPLACE INTO site_settings VALUES('journal_home',?)",[input('show')==='1'?'1':'0']);
        } elseif ($action==='journal-history') {
            $result['history']=jQuery('SELECT id,stamp,payload FROM journal_revisions WHERE post=? ORDER BY id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);
            $result['recovery']=jQuery('SELECT payload FROM journal_recovery WHERE post=?',[$id])->fetchColumn();
        } else {
            jCheck(empty($post['trashedAt']), 'Najpierw przywróć wpis z kosza.');
            jCheck(in_array($action,['journal-auto','journal-save'],true));
            jCheck((int)input('version')===($post['version']??0),'Wpis zmienił się w innej karcie. Odśwież panel.');
            $raw=input('data');
            jCheck(strlen($raw)<=250000,'Wpis jest zbyt długi.');
            $data=json_decode($raw,true,32);
            jCheck(is_array($data));
            if ($action==='journal-auto') {
                jCheck($id>0,'Nowy szkic jest przechowywany w karcie przeglądarki.');
                jQuery('INSERT OR REPLACE INTO journal_recovery VALUES(?,?)',[$id,$raw]);
            } else {
                $p=jClean($data,$id);
                $json=json_encode($p,JSON_THROW_ON_ERROR);
                db()->beginTransaction();
                if ($id) {
                    jUpdate($id,$p);
                } else {
                    // Avoid reusing a purged ID still mentioned in an older article revision.
                    $id=random_int(1000000,9007199254740991);
                    jQuery('INSERT INTO journal_posts(id,payload) VALUES(?,?)',[$id,$json]);
                }
                jQuery('INSERT OR IGNORE INTO journal_urls VALUES(?,?)',[$p['slug'],$id]);
                if ((int)input('id')) jQuery('DELETE FROM journal_recovery WHERE post=?',[$id]);
                db()->commit();
                $result['id']=$id;
                $result['version']=($post['version']??0)+1;
            }
        }
        echo json_encode($result,JSON_THROW_ON_ERROR);
    } catch(Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        http_response_code(422);
        echo json_encode(['error'=>$ex instanceof InvalidArgumentException?$ex->getMessage():'Nie udało się zapisać zmian.']);
    }
    exit;
}

function journalRoute(string $path): void {
    $posts=jPosts();
    if ($path==='/dziennik/' || (preg_match('~^/dziennik/kategoria/([a-z0-9-]+)/$~D',$path,$m) && isset(jCategories()[$m[1]]))) {
        $filter=$m[1]??'';
        if ($filter) $posts=array_filter($posts,fn($p)=>$p['category']===$filter);
        render('journal',$filter?jCategories()[$filter]:'Dziennik pracowni',compact('posts','filter'),200,!array_filter($posts,'indexableItem') || isset($_GET['ile']) || !empty($GLOBALS['maintenancePreview']));
        return;
    }
    if (preg_match('~^/dziennik/([a-z0-9-]+)/$~D',$path,$m)) {
        $id=jQuery('SELECT post FROM journal_urls WHERE slug=?',[$m[1]])->fetchColumn();
        if (isset($posts[$id])) {
            $entry=$posts[$id];
            if ($entry['slug']!==$m[1]) { header('Location: /dziennik/'.$entry['slug'].'/',true,301); return; }
            if ($_SERVER['REQUEST_METHOD']==='GET' && empty($GLOBALS['maintenancePreview'])) jQuery('UPDATE journal_posts SET views=views+1 WHERE id=?',[$id]);
            render('article',$entry['title'],compact('entry'),200,!indexableItem($entry) || !empty($GLOBALS['maintenancePreview']));
            return;
        }
    }
    render('message','Brak wpisu',['message'=>'Nie znaleziono wpisu.'],404,true);
}
function jMinutes(array $p): int {
    return max(1,(int)ceil(count(preg_split('/\s+/u',implode(' ',array_column($p['blocks'],'text'))))/200));
}
function jCard(array $p,bool $large=false): void {
    $cats=jCategories();
    ?>
    <a class="j-card <?= $large?'j-lead':'' ?>" href="/dziennik/<?= e($p['slug']) ?>/">
      <img src="<?= e($p['cover']) ?>" alt="<?= e($p['alt']) ?>" <?= $large?'':'loading="lazy"' ?>>
      <div><small><?= e($cats[$p['category']]) ?></small>
      <h3><?= e($p['title']) ?></h3><p><?= e($p['excerpt']) ?></p>
      <span><?= jDate($p['date']) ?> · <?= jMinutes($p) ?> min czytania</span></div>
    </a>
    <?php
}
function jProducts(array $p): array {
    $ids=$p['products'];
    foreach($p['blocks'] as $b) if ($b['type']==='product') $ids[]=$b['text'];
    return array_unique($ids);
}
function journalStrip(string $slug='',?array $entry=null): void {
    $posts=jPosts();
    if ($slug) $posts=array_filter($posts,fn($p)=>in_array($slug,jProducts($p),true));
    elseif ($entry) {
        unset($posts[$entry['id']]);
        $priority=array_flip($entry['related']);
        $rank=fn($p)=>$priority[$p['id']]??($p['category']===$entry['category']?1000:2000);
        uasort($posts,fn($a,$b)=>$rank($a)<=>$rank($b));
    } else uasort($posts,fn($a,$b)=>$b['home']<=>$a['home']);
    if (!$posts) return;
    ?><section class="j-strip container"><h2><?= $entry?'Czytaj dalej':'Z dziennika pracowni' ?></h2>
    <div class="j-grid"><?php foreach(array_slice($posts,0,3) as $p) jCard($p); ?></div>
    <a href="/dziennik/">Zobacz wszystkie wpisy →</a></section><?php
}
function jInline(string $text): string {
    $safe=e($text);
    $safe=preg_replace('~\[([^\]\n]+)\]\((https://[^\s()]+|/(?!/)[a-zA-Z0-9_/-]*)\)~u','<a href="$2">$1</a>',$safe);
    return nl2br(preg_replace(['~\*\*(.+?)\*\*~','~\*([^*\n]+)\*~'],['<strong>$1</strong>','<em>$1</em>'],$safe));
}
function jProduct(string $slug): void {
    if (!$model=product($slug)) return;
    ?><a class="j-product" href="/produkt/<?= e($slug) ?>/"><img loading="lazy" src="<?= e($model['image']) ?>" alt=""><strong><?= e($model['name']) ?><?= empty($model['demo'])?'':' · Demo' ?></strong> →</a><?php
}
