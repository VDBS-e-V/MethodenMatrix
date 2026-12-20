<?php

namespace App\Modules\Methods\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * F-03 Schlagwort (M10): freies Mehrfachwert-Feld je Methodenstand, siehe
 * Migrations-Docblock (tags.php) - bewusst keine eigene
 * Verwaltungsoberflaeche wie bei Phase/SocialForm/MethodType, Tags werden
 * beim Bearbeiten/Importieren einer Methode frei vergeben und bei Bedarf
 * automatisch angelegt (siehe TagService::resolveOrCreateMany()).
 */
class Tag extends Model
{
    /** @var list<string> */
    protected $fillable = ['name'];

    /** @return BelongsToMany<MethodVersion, $this> */
    public function versions(): BelongsToMany
    {
        return $this->belongsToMany(MethodVersion::class, 'method_version_tag');
    }
}
