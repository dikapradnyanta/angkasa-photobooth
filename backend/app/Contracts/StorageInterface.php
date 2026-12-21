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
     * Upload beberapa file secara paralel dan kembalikan metadata dengan key yang sama.
     *
     * @param  array<int|string, UploadedFile>  $files
     * @return array<int|string, array{public_id:string,url:string,secure_url:string,thumbnail_url:?string,format:?string,width:?int,height:?int,bytes:?int,resource_type:?string}>
     */
    public function uploadMany(array $files, array $options = []): array;

    /**
     * Hapus file berdasarkan public identifier.
     */
    public function delete(string $publicId, array $options = []): bool;
}
