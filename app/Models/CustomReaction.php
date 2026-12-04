<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomReaction extends Model {
    protected $fillable = ['name','pack','image_path','symbol','is_pro','is_active','sort_order','is_dislike'];
    protected $casts = ['is_pro'=>'boolean','is_active'=>'boolean','sort_order'=>'integer'];
}
