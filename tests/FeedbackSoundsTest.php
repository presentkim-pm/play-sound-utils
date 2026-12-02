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
        $presets = [
            'success' => FeedbackSounds::success(...),
            'error' => FeedbackSounds::error(...),
            'toggleOn' => FeedbackSounds::toggleOn(...),
            'toggleOff' => FeedbackSounds::toggleOff(...),
            'open' => FeedbackSounds::open(...),
            'close' => FeedbackSounds::close(...),
            'confirm' => FeedbackSounds::confirm(...),
            'warn' => FeedbackSounds::warn(...),
            'dispose' => FeedbackSounds::dispose(...),
        ];
        foreach($presets as $name => $preset){
            $first = $preset();
            self::assertNotSame($first, $preset(), $name);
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
