<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $category
 * @property string $title_cs
 * @property string $title_en
 * @property string $body_cs
 * @property string $body_en
 * @property bool $is_public
 * @property string $source_url
 * @property string $project_slug
 * @property string $entry_type
 * @property int $revision
 * @property ?\Cake\I18n\DateTime $first_published_at
 * @property ?\Cake\I18n\DateTime $created_at
 * @property ?\Cake\I18n\DateTime $updated_at
 * @property \Cake\I18n\DateTime $published_at
 */
final class JournalEntry extends Entity
{
    /**
     * @var array<string,bool>
     */
    protected array $_accessible = [
        'category' => true, 'title_cs' => true, 'title_en' => true,
        'body_cs' => true, 'body_en' => true, 'is_public' => true,
        'source_url' => true, 'published_at' => true,
        'project_slug' => true, 'entry_type' => true, 'revision' => true,
        'first_published_at' => true, 'created_at' => true, 'updated_at' => true,
    ];
}
