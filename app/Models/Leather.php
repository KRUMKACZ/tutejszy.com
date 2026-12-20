<?php
declare(strict_types=1);
function defaultLeatherColors(): array {
    return [
        'cognac'=>['label'=>'Koniakowy','hex'=>'#a66b3e'],
        'brown'=>['label'=>'Brązowy','hex'=>'#63402c'],
        'black'=>['label'=>'Czarny','hex'=>'#242424'],
        'natural'=>['label'=>'Naturalny','hex'=>'#d5b28d'],
        'olive'=>['label'=>'Oliwkowy','hex'=>'#656b49']
    ];
}
function leatherColors(array $product): array {
    if (!empty($product['materials'])) {
        $colors=[];
        $all=materials();
        foreach($product['materials'] as $id) {
            $m=$all[$id]??null;
            if (empty($m['active'])) continue;
            $colors['material-'.$id]=['label'=>implode(' · ',array_filter([$m['label'],$m['type'],$m['thickness'],$m['article']])),'hex'=>$m['hex'],'photo'=>$m['photo']];
        }
        return $colors;
    }
    return !empty($product['leather_colors']) ? $product['leather_colors'] : defaultLeatherColors();
}
/** Empty selection restores the standard palette. Additional colors: name | #RRGGBB. */
function parseLeatherColors(mixed $selected,string $custom): array {
    $defaults=defaultLeatherColors();
    if (!is_array($selected) || count($selected)>count($defaults) || strlen($custom)>3000 || preg_match('//u',$custom)!==1) throw new InvalidArgumentException('Sprawdź kolory skóry.');
    $colors=[];
    foreach ($selected as $key) {
        if (!is_string($key) || !isset($defaults[$key])) throw new InvalidArgumentException('Nieznany kolor standardowy.');
        $colors[$key]=$defaults[$key];
    }
    foreach (preg_split('/\R/u',$custom) ?: [] as $line) {
        if (trim($line)==='') continue;
        $parts=explode('|',$line);
        $label=trim($parts[0]); $hex=trim($parts[1]??'');
        if (count($parts)!==2 || $label==='' || strlen($label)>100 || preg_match('/[\x00-\x1F\x7F]/',$label) || !preg_match('/^#[0-9a-f]{6}$/iD',$hex)) throw new InvalidArgumentException('Kolor własny: wpisz nazwę | #RRGGBB, po jednym wierszu.');
        $hex=strtolower($hex);
        $key='custom-'.substr(hash('sha256',$label.'|'.$hex),0,20);
        $colors[$key]=['label'=>$label,'hex'=>$hex];
        if (count($colors)>20) throw new InvalidArgumentException('Maksymalnie 20 kolorów na model.');
    }
    return $colors;
}
