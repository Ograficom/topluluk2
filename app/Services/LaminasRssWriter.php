<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Laminas\Feed\Writer\Feed;

final class LaminasRssWriter
{
    private const MEDIA = 'http://search.yahoo.com/mrss/';
    private const DC = 'http://purl.org/dc/elements/1.1/';

    public function render(string $title, string $description, string $siteUrl, string $feedUrl, int $builtAt, array $items): string
    {
        $feed = new Feed();
        $feed->setTitle($this->text($title) ?: 'OgraFi');
        $feed->setDescription($this->text($description) ?: 'OgraFi yazıları.');
        $feed->setLink($siteUrl);
        $feed->setFeedLink($feedUrl, 'rss');
        $feed->setLanguage('tr-TR');
        $feed->setDateModified($builtAt);
        $feed->setLastBuildDate($builtAt);

        $itemsByLink = [];
        foreach ($items as $item) {
            $entry = $feed->createEntry();
            $entry->setTitle($this->text($item['title']) ?: 'OgraFi');
            $entry->setLink($item['link']);
            $entry->setId($item['link']); // Keep the existing GUID to avoid duplicate subscriptions.
            $entry->setDescription($this->text($item['description']) ?: 'OgraFi');
            if ($item['content'] !== '') $entry->setContent($this->text($item['content']));
            $entry->addAuthor(['name' => $this->text($item['author']) ?: 'OgraFi']);
            $entry->setDateCreated($item['published']);
            $entry->setDateModified($item['published']);
            foreach ($item['categories'] as $category) {
                if (($label = $this->text($category)) !== '') $entry->addCategory(['label' => $label, 'term' => $label]);
            }
            $feed->addEntry($entry);
            $itemsByLink[$item['link']] = $item;
        }

        // Extend the standards writer with Media RSS, using DOM rather than XML concatenation.
        $document = new DOMDocument('1.0', 'UTF-8');
        if (! $document->loadXML($feed->export('rss'), LIBXML_NONET)) {
            throw new \RuntimeException('Laminas RSS export could not be parsed.');
        }
        $document->documentElement->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:media', self::MEDIA);
        $document->documentElement->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:dc', self::DC);
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('dc', self::DC);
        foreach ($xpath->query('/rss/channel/item') as $node) {
            if (! $node instanceof DOMElement) continue;
            $link = $xpath->evaluate('string(link)', $node);
            $item = $itemsByLink[$link] ?? null;
            if ($item === null) continue;

            // Explicitly normalize writer output, including items without images.
            $guid = $xpath->query('guid', $node)->item(0);
            if (! $guid instanceof DOMElement) {
                $guid = $document->createElement('guid');
                $node->appendChild($guid);
            }
            $guid->setAttribute('isPermaLink', 'true');
            $this->replaceText($document, $guid, $link);

            $summary = $xpath->query('description', $node)->item(0);
            if (! $summary instanceof DOMElement) {
                $summary = $document->createElement('description');
                $node->appendChild($summary);
            }
            while ($summary->firstChild) $summary->removeChild($summary->firstChild);
            // The service has already escaped HTML markup without encoding quotes.
            // Use a CDATA node directly rather than letting the writer escape twice.
            $value = $this->text($item['description']);
            foreach (explode(']]>', $value) as $index => $part) {
                if ($index > 0) $summary->appendChild($document->createTextNode(']]>'));
                $summary->appendChild($document->createCDATASection($part));
            }

            foreach (iterator_to_array($xpath->query('author | dc:creator', $node)) as $oldAuthor) {
                $node->removeChild($oldAuthor);
            }
            $creator = $document->createElementNS(self::DC, 'dc:creator');
            $this->replaceText($document, $creator, $item['author']);
            $node->appendChild($creator);

            $images = $item['media'];
            if ($images === []) continue;
            $thumbnail = $document->createElementNS(self::MEDIA, 'media:thumbnail');
            $thumbnail->setAttribute('url', $images[0]['url']);
            $node->appendChild($thumbnail);
            foreach ($images as $image) {
                $media = $document->createElementNS(self::MEDIA, 'media:content');
                $media->setAttribute('url', $image['url']);
                $media->setAttribute('medium', 'image');
                $this->mediaText($document, $media, 'media:title', $image['alt']);
                if ($image['caption'] !== '') $this->mediaText($document, $media, 'media:description', $image['caption']);
                $node->appendChild($media);
            }
        }

        $xml = $document->saveXML();
        if ($xml === false) throw new \RuntimeException('RSS serialization failed.');
        return $xml;
    }

    private function replaceText(DOMDocument $document, DOMElement $node, string $value): void
    {
        while ($node->firstChild) $node->removeChild($node->firstChild);
        $node->appendChild($document->createTextNode($this->text($value)));
    }

    private function mediaText(DOMDocument $document, DOMElement $parent, string $name, string $value): void
    {
        $node = $document->createElementNS(self::MEDIA, $name);
        $node->setAttribute('type', 'plain');
        $node->appendChild($document->createTextNode($this->text($value)));
        $parent->appendChild($node);
    }

    private function text(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    }
}
