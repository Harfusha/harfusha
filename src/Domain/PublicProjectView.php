<?php
declare(strict_types=1);

namespace App\Domain;

use App\Support\Html;
use App\Support\Language;

/**
 * Allowlisted API representation: the public endpoint must never serialize
 * arbitrary ORM entities or accidentally disclose private repository URLs.
 */
final readonly class PublicProjectView
{
    /**
     * Initialize the immutable domain model with validated inputs.
     */
    public function __construct(private Project $project)
    {
    }

    /**
     * @return array{slug:string,name:string,category:string,status:string,featured:bool,summary:string,problem:string,solution:string,stack:list<string>,features:list<string>,year:string,repository:?string,demo:?string,latest_release:?string,latest_release_date:?string,release_url:?string,release_source:?string,release_checked_at:?string}
     */
    public function toArray(Language $language): array
    {
        $repository = !$this->project->private && Html::safeUrl($this->project->repo) !== '#'
            ? $this->project->repo
            : null;
        // Curated demos are local route IDs, never external URLs.
        $demo = $this->project->demo === 'homelab' ? $language->path('/homelab') : null;

        return [
            'slug' => $this->project->slug,
            'name' => $this->project->name,
            'category' => $this->project->category,
            'status' => $this->project->status,
            'featured' => $this->project->featured,
            'summary' => $this->project->summary($language),
            'problem' => $this->project->problem($language),
            'solution' => $this->project->solution($language),
            'stack' => $this->project->stack,
            'features' => $this->project->localizedFeatures($language),
            'year' => $this->project->year,
            'repository' => $repository,
            'demo' => $demo,
            'latest_release' => $repository !== null && $this->project->latestPublicRelease !== '' ? $this->project->latestPublicRelease : null,
            'latest_release_date' => $repository !== null && $this->project->latestPublicReleaseDate !== '' ? $this->project->latestPublicReleaseDate : null,
            'release_url' => $repository !== null && Html::safeUrl($this->project->releaseUrl) !== '#' ? $this->project->releaseUrl : null,
            'release_source' => $repository === null ? null : ($this->project->releaseCheckedAt !== null ? 'github-public-api' : ($this->project->latestPublicRelease !== '' ? 'reviewed-snapshot' : null)),
            'release_checked_at' => $repository !== null ? $this->project->releaseCheckedAt : null,
        ];
    }
}
