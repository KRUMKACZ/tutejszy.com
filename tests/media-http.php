<?php
declare(strict_types=1);
// Only run under the authenticated, isolated HTTP fixture.
if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
    echo "Media encoding tests skipped (GD WebP unavailable)\n";
    return;
}
$mediaTest=static function(string $token): void {
    global $base,$cookie;
    $dir=getenv('TUTEJSZY_STORAGE').'/images';
    $send=static function(array $photos,array $fields,int $status) use ($base,$cookie,$token): void {
        $boundary='studio-'.bin2hex(random_bytes(12));
        $data='';
        foreach (['csrf'=>$token]+$fields as $key=>$value) {
            $data.="--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
        }
        foreach ($photos as $photo) {
            $data.="--$boundary\r\nContent-Disposition: form-data; name=\"photos[]\"; filename=\"test.png\"\r\nContent-Type: image/png\r\n\r\n$photo\r\n";
        }
        $data.="--$boundary--\r\n";
        $headers="Cookie: $cookie\r\nContent-Type: multipart/form-data; boundary=$boundary";
        file_get_contents($base.'/admin/',false,stream_context_create(['http'=>[
            'method'=>'POST','header'=>$headers,'content'=>$data,'ignore_errors'=>true,'follow_location'=>0
        ]]));
        if (!str_contains($http_response_header[0]," $status ")) throw new RuntimeException('Unexpected media response '.$http_response_header[0]);
    };
    $png=file_get_contents(__DIR__.'/../public/assets/images/tutejszy-logo-v2-40.png');
    $upload=['action'=>'media-upload'];
    $before=glob($dir.'/*.webp')?:[];
    $send([$png,'not an image'],$upload,200);
    if ((glob($dir.'/*.webp')?:[])!==$before) throw new RuntimeException('Invalid batch left files behind');
    $send([$png,$png],$upload,303);
    $added=array_values(array_diff(glob($dir.'/*.webp'),$before));
    if (count($added)!==2) throw new RuntimeException('Expected two images');
    has(req('/admin/',200),'Identyczne pliki · 2');
    $url='/media/'.basename($added[0]);
    $replace=['action'=>'media-replace','media'=>$url];
    $old=req($url,200);
    $next=file_get_contents(__DIR__.'/../public/assets/images/journal/1.webp');
    $send([$next],$replace,200);
    if ($old!==req($url,200)) throw new RuntimeException('Unconfirmed replacement');
    $send([$next],$replace+['confirm'=>'1'],303);
    if ($old===req($url,200)) throw new RuntimeException('Image not replaced');
    echo "Media checks passed\n";
};
$mediaTest($journalToken);
