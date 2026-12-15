<?php
// file generated with AI assistance: Claude Code - 2026-12-14 23:35:00 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * Minimal loggable entity for the tests that flush through a real
 * EntityManager.
 */
#[ORM\Entity]
#[ORM\Table(name: 'test_note')]
#[Gedmo\Loggable]
class Note
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Gedmo\Versioned]
    public string $title = '';
}
