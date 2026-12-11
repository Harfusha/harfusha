<?php
declare(strict_types=1);

namespace App\Domain;

use App\Support\Html;
use InvalidArgumentException;

/**
 * Boundary validator for all manually curated content. These files become public HTML;
 * reject incomplete records instead of silently converting them into empty strings.
 * This is deliberately independent of CakePHP to run during a pre-deployment audit.
 */
final class PublicContentValidator
{
    /** @param list<array<string,mixed>> $records */
    public static function validate(string $name, array $records): void
    {
        if (count($records) > 2000) {
            throw new InvalidArgumentException('Public dataset exceeds safe record limit: ' . $name);
        }
        $seen = [];
        foreach ($records as $index => $record) {
            $label = $name . '[' . $index . ']';
            $key = match ($name) {
                'projects.json' => self::project($record, $label),
                'topology.json' => self::topology($record, $label),
                'connections.json' => self::connection($record, $label),
                'contributions.json' => self::contribution($record, $label),
                'journal.json' => self::journal($record, $label),
                'evidence.json' => self::evidenceItem($record, $label),
                'maker.json' => self::maker($record, $label),
                'decisions.json' => self::decision($record, $label),
                'flows.json' => self::flow($record, $label),
                default => throw new InvalidArgumentException('Unrecognized public dataset'),
            };
            $keys = [$key];
            if ($name === 'journal.json') {
                $keys[] = JournalFeed::legacyTitleHashId($record);
            }
            foreach (array_unique($keys) as $identity) {
                $mapped = $name === 'journal.json' ? JournalFeed::canonicalEntryAlias($identity) : null;
                if (isset($seen[$identity]) || ($mapped !== null && $mapped !== $key)) {
                    throw new InvalidArgumentException('Duplicated identifier: ' . $label);
                }
                $seen[$identity] = true;
            }
        }
    }

    /** @param array<string,mixed> $row */
    private static function evidenceItem(array $row, string $label): string
    {
        $id = self::string($row, 'id', $label, 3, 100);
        self::string($row, 'project_id', $label, 2, 80);
        $version = $row['schema_version'] ?? null;
        if (!is_int($version) || $version !== 1) {
            throw new InvalidArgumentException('Unsupported evidence schema version: ' . $label);
        }
        $claim = $row['claim'] ?? null;
        if (!is_array($claim)) {
            throw new InvalidArgumentException('Missing evidence claim: ' . $label);
        }
        /** @var array<string, mixed> $claim */
        $cs = self::string($claim, 'cs', $label, 5, 2000);
        $en = self::string($claim, 'en', $label, 5, 2000);
        PublicText::assertRenderable($cs);
        PublicText::assertRenderable($en);

        $evidenceList = $row['evidence'] ?? null;
        if (!is_array($evidenceList) || !array_is_list($evidenceList) || count($evidenceList) < 1) {
            throw new InvalidArgumentException('Missing evidence list: ' . $label);
        }
        $seenEvidence = [];
        foreach ($evidenceList as $eIndex => $eItem) {
            if (!is_array($eItem)) {
                throw new InvalidArgumentException('Invalid evidence item: ' . $label);
            }
            /** @var array<string, mixed> $eItem */
            $eLabel = $label . '.evidence[' . $eIndex . ']';
            $evidenceId = self::string($eItem, 'id', $eLabel, 3, 100);
            if (isset($seenEvidence[$evidenceId])) {
                throw new InvalidArgumentException('Duplicate evidence identifier: ' . $eLabel);
            }
            $seenEvidence[$evidenceId] = true;
            $kind = self::string($eItem, 'kind', $eLabel, 2, 50);
            if (!in_array($kind, EngineeringEvidence::ALLOWED_KINDS, true)) {
                throw new InvalidArgumentException('Unknown evidence kind ' . $kind . ': ' . $eLabel);
            }
            $visibility = self::string($eItem, 'visibility', $eLabel, 2, 50);
            if (!in_array($visibility, ['public', 'redacted'], true)) {
                throw new InvalidArgumentException('Unknown evidence visibility: ' . $eLabel);
            }
            $status = self::string($eItem, 'verification_status', $eLabel, 2, 50);
            if (!in_array($status, EngineeringEvidence::ALLOWED_STATUSES, true)) {
                throw new InvalidArgumentException('Unknown evidence verification status: ' . $eLabel);
            }
            $method = self::string($eItem, 'method', $eLabel, 5, 2000);
            PublicText::assertRenderable($method);
            self::stringList($eItem, 'limitations', $eLabel, 0, 20, 500);
            foreach (['method_cs', 'method_en'] as $field) {
                if (isset($eItem[$field])) {
                    PublicText::assertRenderable(self::string($eItem, $field, $eLabel, 5, 2000));
                }
            }
            foreach (['limitations_cs', 'limitations_en'] as $field) {
                if (isset($eItem[$field])) {
                    self::stringList($eItem, $field, $eLabel, 0, 20, 500);
                }
            }

            $verifiedAt = $eItem['verified_at'] ?? null;
            $revision = $eItem['revision'] ?? null;
            $sourceUrl = $eItem['source_url'] ?? null;
            $hash = $eItem['artifact_sha256'] ?? null;
            if ($verifiedAt !== null) {
                if (!is_string($verifiedAt) || $verifiedAt === '') {
                    throw new InvalidArgumentException('Invalid evidence date: ' . $eLabel);
                }
                self::date($verifiedAt, $eLabel);
            }
            if ($revision !== null && (!is_string($revision) || trim($revision) === '')) {
                throw new InvalidArgumentException('Invalid evidence revision: ' . $eLabel);
            }
            if ($sourceUrl !== null && (!is_string($sourceUrl) || Html::safeUrl($sourceUrl) === '#')) {
                throw new InvalidArgumentException('Invalid evidence source URL: ' . $eLabel);
            }
            if ($hash !== null && (!is_string($hash) || preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1)) {
                throw new InvalidArgumentException('Invalid evidence SHA-256: ' . $eLabel);
            }
            if ($status === 'verified' && ($verifiedAt === null || $revision === null || ($sourceUrl === null && $hash === null))) {
                throw new InvalidArgumentException('Verified evidence requires a revision, date and source or digest: ' . $eLabel);
            }
        }

        $publication = $row['publication'] ?? null;
        if (!is_array($publication)) {
            throw new InvalidArgumentException('Missing publication block: ' . $label);
        }
        /** @var array<string, mixed> $publication */
        $pubState = self::string($publication, 'state', $label, 2, 50);
        if (!in_array($pubState, EngineeringClaim::ALLOWED_PUBLICATION_STATES, true)) {
            throw new InvalidArgumentException('Invalid publication state: ' . $label);
        }

        return $id;
    }

    /** @param array<string,mixed> $row */
    private static function project(array $row, string $label): string
    {
        $slug = self::string($row, 'slug', $label, 1, 80);
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) {
            throw new InvalidArgumentException('Invalid project slug: ' . $label);
        }
        foreach (
            [
            'name', 'category', 'status', 'year', 'repo', 'demo',
            'summary_cs', 'summary_en', 'problem_cs', 'problem_en',
            'solution_cs', 'solution_en',
            ] as $field
        ) {
            self::string($row, $field, $label, in_array($field, ['repo','demo'], true) ? 0 : 1, 3000);
        }
        $featured = $row['featured'] ?? null;
        $isPrivate = $row['private'] ?? null;
        if (!is_bool($featured) || !is_bool($isPrivate)) {
            throw new InvalidArgumentException('Project privacy and feature flags must be boolean: ' . $label);
        }
        if (ProjectStatus::tryFrom(self::string($row, 'status', $label, 1, 20)) === null) {
            throw new InvalidArgumentException('Unknown project status: ' . $label);
        }
        if (preg_match('/^20\d{2}$/D', self::string($row, 'year', $label, 4, 4)) !== 1) {
            throw new InvalidArgumentException('Invalid project year: ' . $label);
        }
        if (!in_array(self::string($row, 'demo', $label, 0, 30), ['','homelab'], true)) {
            throw new InvalidArgumentException('Unknown project demonstration: ' . $label);
        }
        $repo = self::string($row, 'repo', $label, 0, 255);
        if ($isPrivate && $repo !== '') {
            throw new InvalidArgumentException('Private repository link is forbidden: ' . $label);
        }
        if ($repo !== '' && preg_match('~^https://github\.com/[A-Za-z0-9-]+/[A-Za-z0-9_.-]+$~D', $repo) !== 1) {
            throw new InvalidArgumentException('Unexpected repository URL: ' . $label);
        }
        self::stringList($row, 'stack', $label, 1, 30, 70);
        self::stringList($row, 'features', $label, 1, 30, 200);
        if (array_key_exists('features_cs', $row)) {
            self::stringList($row, 'features_cs', $label, 1, 30, 200);
            if (
                !is_array($row['features_cs'])
                || !is_array($row['features'] ?? null)
                || count($row['features_cs']) !== count($row['features'])
            ) {
                throw new InvalidArgumentException('Feature translations do not match: ' . $label);
            }
        }

        if (array_key_exists('latest_public_release', $row)) {
            self::string($row, 'latest_public_release', $label, 0, 40);
        }
        if (array_key_exists('latest_public_release_date', $row)) {
            $relDate = self::string($row, 'latest_public_release_date', $label, 0, 32);
            if ($relDate !== '') {
                self::date($relDate, $label);
            }
        }
        if (array_key_exists('release_url', $row)) {
            $relUrl = self::string($row, 'release_url', $label, 0, 255);
            if ($isPrivate && $relUrl !== '') {
                throw new InvalidArgumentException('Private release URL is forbidden: ' . $label);
            }
            if (
                $relUrl !== ''
                && preg_match('~^https://github\.com/[A-Za-z0-9-]+/[A-Za-z0-9_.-]+/releases/tag/[A-Za-z0-9_.-]+$~D', $relUrl) !== 1
            ) {
                throw new InvalidArgumentException('Unexpected release URL: ' . $label);
            }
        }

        return $slug;
    }

    /** @param array<string,mixed> $row */
    private static function topology(array $row, string $label): string
    {
        $id = self::string($row, 'id', $label, 1, 32);
        if (
            preg_match('/^[a-z][a-z0-9-]*$/D', $id) !== 1
            || !in_array($row['kind'] ?? null, ['uplink','network','compute','storage','device'], true)
        ) {
            throw new InvalidArgumentException('Invalid topology identifier or kind: ' . $label);
        }
        foreach (['name','name_cs','description_cs','description_en'] as $key) {
            self::string($row, $key, $label, 1, 1000);
        }
        foreach (['x','y'] as $coordinate) {
            $v = $row[$coordinate] ?? null;
            if (!is_int($v) || $v < 0 || $v > 1100) {
                throw new InvalidArgumentException('Invalid diagram coordinate: ' . $label);
            }
        }
        $tech = self::stringList($row, 'tech', $label, 0, 30, 80);
        $techCs = self::stringList($row, 'tech_cs', $label, 0, 30, 80);
        $services = self::stringList($row, 'services', $label, 0, 50, 100);
        $servicesCs = self::stringList($row, 'services_cs', $label, 0, 50, 100);
        if (count($tech) !== count($techCs) || count($services) !== count($servicesCs)) {
            throw new InvalidArgumentException('Topology labels must match across locales: ' . $label);
        }
        self::stringList($row, 'depends', $label, 0, 30, 32);

        return $id;
    }

    /** @param array<string,mixed> $row */
    private static function flow(array $row, string $label): string
    {
        $id = self::string($row, 'id', $label, 1, 32);
        if (preg_match('/^[a-z][a-z0-9-]*$/D', $id) !== 1) {
            throw new InvalidArgumentException('Invalid public flow identifier: ' . $label);
        }
        foreach (['title_cs','title_en','description_cs','description_en'] as $key) {
            self::string($row, $key, $label, 1, 600);
        }
        $path = self::stringList($row, 'path', $label, 2, 16, 32);
        $stepsCs = self::stringList($row, 'steps_cs', $label, 2, 16, 200);
        $stepsEn = self::stringList($row, 'steps_en', $label, 2, 16, 200);
        if (count($path) !== count($stepsCs) || count($path) !== count($stepsEn)) {
            throw new InvalidArgumentException('Public flow steps do not match path: ' . $label);
        }

        return $id;
    }

    /** @param array<string,mixed> $row */
    private static function connection(array $row, string $label): string
    {
        $from = self::string($row, 'from', $label, 1, 80);
        $to = self::string($row, 'to', $label, 1, 80);
        self::string($row, 'type', $label, 2, 40);

        return $from . '>' . $to;
    }

    /** @param array<string,mixed> $row */
    private static function contribution(array $row, string $label): string
    {
        $url = self::string($row, 'source_url', $label, 1, 255);
        $repo = self::string($row, 'repository', $label, 1, 180);
        self::string($row, 'title', $label, 1, 250);
        if (
            !in_array($row['kind'] ?? null, ['pr','issue'], true)
            || !in_array($row['state'] ?? null, ['merged','open','closed','completed'], true)
        ) {
            throw new InvalidArgumentException('Invalid contribution state: ' . $label);
        }
        $type = $row['kind'] === 'pr' ? 'pull' : 'issues';
        if (
            preg_match(
                '~^https://github\.com/([A-Za-z0-9-]+/[A-Za-z0-9_.-]+)/' . $type . '/[1-9][0-9]*$~D',
                $url,
                $m,
            ) !== 1
            || $m[1] !== $repo
        ) {
            throw new InvalidArgumentException('Contribution URL/repository mismatch: ' . $label);
        }
        self::date(self::string($row, 'published_at', $label, 10, 32), $label);

        return $url;
    }

    /** @param array<string,mixed> $row */
    private static function journal(array $row, string $label): string
    {
        if (array_key_exists('id', $row)) {
            throw new InvalidArgumentException('Database ID is not a curated journal field: ' . $label);
        }
        foreach (['title_cs','title_en','body_cs','body_en','category'] as $key) {
            self::string($row, $key, $label, 1, $key === 'category' ? 40 : 4000);
        }
        if (array_key_exists('type', $row) && !in_array($row['type'], JournalQuery::TYPES, true)) {
            throw new InvalidArgumentException('Invalid journal change type: ' . $label);
        }
        if (array_key_exists('featured', $row) && !is_bool($row['featured'])) {
            throw new InvalidArgumentException('Invalid featured journal flag: ' . $label);
        }
        $when = self::string($row, 'published_at', $label, 10, 32);
        self::date($when, $label);
        $link = array_key_exists('source_url', $row)
            ? self::string($row, 'source_url', $label, 0, 255)
            : '';
        if ($link !== '' && !JournalFeed::isSourceUrl($link)) {
            throw new InvalidArgumentException('Unsafe journal source: ' . $label);
        }
        if (isset($row['stable_id'])) {
            $stableId = self::string($row, 'stable_id', $label, 6, 70);
            if (preg_match('/^entry-[a-z0-9-]{6,64}$/D', $stableId) !== 1 || preg_match('/^entry-db-[1-9][0-9]*$/D', $stableId) === 1) {
                throw new InvalidArgumentException('Invalid journal stable_id: ' . $label);
            }
        }

        return JournalFeed::entryId($row);
    }

    /** @param array<string,mixed> $row */
    private static function maker(array $row, string $label): string
    {
        $id = self::string($row, 'id', $label, 1, 80);
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $id) !== 1) {
            throw new InvalidArgumentException('Invalid maker project ID: ' . $label);
        }
        foreach (
            [
            'title_cs', 'title_en', 'summary_cs', 'summary_en',
            'method_cs', 'method_en', 'category', 'related',
            ] as $key
        ) {
            self::string($row, $key, $label, 1, $key === 'related' ? 80 : 2000);
        }
        if (
            !in_array($row['status'] ?? null, ['planned','prototype','in-use'], true) ||
            !in_array($row['visual'] ?? null, ['spool','sun','gear','grid','code'], true)
        ) {
            throw new InvalidArgumentException('Unknown maker status/visual: ' . $label);
        }
        self::stringList($row, 'tags', $label, 1, 12, 60);

        return $id;
    }

    /** @param array<string,mixed> $row */
    private static function decision(array $row, string $label): string
    {
        $id = self::string($row, 'id', $label, 2, 80);
        $project = self::string($row, 'project', $label, 2, 80);
        if (
            preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $id) !== 1 ||
            preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $project) !== 1 ||
            !in_array($row['status'] ?? null, ['documented','prototype','planned'], true)
        ) {
            throw new InvalidArgumentException('Invalid decision identifier, status or project: ' . $label);
        }
        foreach (
            ['title_cs','title_en','context_cs','context_en','decision_cs','decision_en',
            'tradeoff_cs','tradeoff_en','evidence_cs','evidence_en'] as $field
        ) {
            self::string($row, $field, $label, 1, 1800);
        }

        return $id;
    }

    /** @param array<string,mixed> $row */
    private static function string(array $row, string $key, string $label, int $min, int $max): string
    {
        $value = $row[$key] ?? null;
        if (
            !is_string($value)
            || strlen($value) < $min
            || strlen($value) > $max * 4
            || ($min > 0 && trim($value) === '')
            || str_contains($value, "\0")
        ) {
            throw new InvalidArgumentException('Invalid field ' . $key . ': ' . $label);
        }
        PublicText::assertRenderable($value);
        // Length is measured in UTF-8 characters in production (mbstring requirement).
        if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > $max) {
            throw new InvalidArgumentException('Field too long ' . $key . ': ' . $label);
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $row
     * @return list<string>
     */
    private static function stringList(array $row, string $key, string $label, int $min, int $max, int $maxChars): array
    {
        $items = $row[$key] ?? null;
        if (!is_array($items) || !array_is_list($items) || count($items) < $min || count($items) > $max) {
            throw new InvalidArgumentException('Invalid list ' . $key . ': ' . $label);
        }
        $validated = [];
        foreach ($items as $item) {
            $validated[] = self::string(['item' => $item], 'item', $label, 1, $maxChars);
        }

        return $validated;
    }

    /**
     * Validate a stable UTC publication date without PHP's permissive relative
     * date parser (which accepts strings like "tomorrow" and rolls over Feb 30).
     * Accepted: YYYY-MM-DD, YYYY-MM-DD HH:MM:SS, and RFC3339 UTC with Z.
     */
    private static function date(string $value, string $label): void
    {
        if (
            preg_match(
                '/^([0-9]{4})-([0-9]{2})-([0-9]{2})' .
                    '(?:(?: ([0-9]{2}):([0-9]{2}):([0-9]{2}))' .
                    '|(?:T([0-9]{2}):([0-9]{2}):([0-9]{2})Z))?$/D',
                $value,
                $matches,
            ) !== 1
        ) {
            throw new InvalidArgumentException('Invalid date format: ' . $label);
        }
        $year = (int)$matches[1];
        if ($year < 2000 || $year > 2100 || !checkdate((int)$matches[2], (int)$matches[3], $year)) {
            throw new InvalidArgumentException('Invalid calendar date: ' . $label);
        }
        $hour = ($matches[4] ?? '') !== '' ? (int)$matches[4] : (int)($matches[7] ?? 0);
        $minute = ($matches[5] ?? '') !== '' ? (int)$matches[5] : (int)($matches[8] ?? 0);
        $second = ($matches[6] ?? '') !== '' ? (int)$matches[6] : (int)($matches[9] ?? 0);
        if ($hour > 23 || $minute > 59 || $second > 59) {
            throw new InvalidArgumentException('Invalid publication time: ' . $label);
        }
    }
}
