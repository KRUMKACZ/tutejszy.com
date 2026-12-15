<?php
declare(strict_types=1);
function catalog(): array {
    $data = json_decode(file_get_contents(ROOT . '/storage/data/products.json'), true, 512, JSON_THROW_ON_ERROR);
    return $data;
}
function product(string $slug): ?array {
    foreach (catalog() as $item) if ($item['slug'] === $slug) return $item;
    return null;
}
function options(array $product): array {
    $common = [
        'leather'=>['label'=>'Kolor skóry','values'=>['cognac'=>'Koniakowy','brown'=>'Brązowy','black'=>'Czarny','natural'=>'Naturalny','olive'=>'Oliwkowy']],
        'thread'=>['label'=>'Kolor nici','values'=>['beige'=>'Beżowy','brown'=>'Brązowy','black'=>'Czarny','matching'=>'W kolorze skóry']],
        'hardware'=>['label'=>'Okucia','values'=>['brass'=>'Mosiądz','nickel'=>'Nikiel','black'=>'Czarne']]
    ];
    $common['size'] = $product['category'] === 'paski'
        ? ['label'=>'Długość do uzgodnienia','values'=>['80'=>'80 cm','90'=>'90 cm','100'=>'100 cm','110'=>'110 cm','custom'=>'Inna (w uwagach)']]
        : ['label'=>'Rozmiar','values'=>['small'=>'Mały','standard'=>'Standardowy','large'=>'Duży']];
    return $common;
}
function configuration(array $product, array $values): array {
    $result = [];
    foreach (options($product) as $key=>$option) {
        $value = $values[$key] ?? null;
        if (!is_string($value) || !array_key_exists($value, $option['values'])) throw new InvalidArgumentException('Wybierz wszystkie dostępne opcje.');
        $result[$option['label']] = $option['values'][$value];
    }
    $personal = $values['personalization'] ?? '';
    if (!is_string($personal) || strlen($personal)>100 || preg_match('/[\x00-\x1F\x7F]/', $personal)) throw new InvalidArgumentException('Nieprawidłowa personalizacja (maks. 100 bajtów).');
    $result['Personalizacja'] = trim($personal) !== '' ? trim($personal) : 'Brak';
    return $result;
}
