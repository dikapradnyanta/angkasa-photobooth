<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface StorageInterface
{
    /**
     * Upload file dan kembalikan metadata penyimpanan.
     *
     * @return array{public_id:string,url:string,secure_url:string,thumbnail_url:?string,format:?string,width:?int,height:?int,bytes:?int,resource_type:?string}
     */
    public function upload(UploadedFile $file, array $options = []): array;

    /**
     * Hapus file berdasarkan public identifier.
     */
    public function delete(string $publicId, array $options = []): bool;
}
