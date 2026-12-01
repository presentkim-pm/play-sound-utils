<?php

declare(strict_types=1);

namespace kim\present\utils\playsound\tests;

use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\playsound\VanillaPlaySounds;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FeedbackSounds::class)]
final class FeedbackSoundsTest extends TestCase{

    public function testEveryPresetReturnsFreshModestSound() : void{
        foreach(['success', 'error', 'toggleOn', 'toggleOff', 'open', 'close', 'confirm', 'warn', 'dispose'] as $name){
            $first = FeedbackSounds::$name();
            self::assertNotSame($first, FeedbackSounds::$name(), $name);
            self::assertNotSame('', $first->getSoundName(), $name);
            self::assertGreaterThanOrEqual(0.5, $first->getVolume(), $name);
            self::assertLessThanOrEqual(1.0, $first->getVolume(), $name);
        }
    }

    public function testToggleOnIsHigherThanToggleOff() : void{
        self::assertSame(FeedbackSounds::toggleOn()->getSoundName(), FeedbackSounds::toggleOff()->getSoundName());
        self::assertGreaterThan(FeedbackSounds::toggleOff()->getPitch(), FeedbackSounds::toggleOn()->getPitch());
    }

    public function testMappedSounds() : void{
        self::assertSame(VanillaPlaySounds::FALSE_PERMISSIONS, FeedbackSounds::error()->getSoundName());
        self::assertSame(VanillaPlaySounds::VAULT_PLACE, FeedbackSounds::confirm()->getSoundName());
    }
}
