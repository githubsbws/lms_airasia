<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** ภาพสไลด์ของไฟล์ PDF (tbl_pdf_slide) — image_slide_name = ลำดับภาพ (slide-{n}.jpg) */
class PdfSlide extends Model
{
    public $timestamps = false;

    protected $table = 'pdf_slide';

    protected $guarded = ['id'];
}
