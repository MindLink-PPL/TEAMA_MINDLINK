protected $fillable = [
    'category_id',
    'title',
    'content',
    'source',
    'status',
    'author_id',
    'published_at',
];

protected $casts = [
    'published_at' => 'datetime',
];

public function category()
{
    return $this->belongsTo(ArticleCategory::class, 'category_id');
}

public function author()
{
    return $this->belongsTo(User::class, 'author_id');
}
