<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\utils\playsound;

/**
 * Named feedback presets for consistent UI feedback without picking raw sounds.
 *
 * Every method returns a new {@link PlaySound}, so callers can freely chain `setVolume()` or `setPitch()`.
 *
 * When sent with `send()`, the sounds follow each player's {@link FeedbackPreferences}: nothing is sent to a player who
 * turned them off, and the volume is scaled by their volume setting. Call `setRespectFeedbackPreferences(false)`
 * to always play. Sounds played through `World::addSound()` are not filtered.
 */
final class FeedbackSounds{

    private function __construct(){}

    private static function preset(PlaySound $sound) : PlaySound{
        return $sound->setRespectFeedbackPreferences();
    }

    /** An action finished successfully. */
    public static function success() : PlaySound{
        return self::preset(VanillaPlaySounds::RANDOM_ORB()->setVolume(0.8));
    }

    /** An action was denied or failed. */
    public static function error() : PlaySound{
        return self::preset(VanillaPlaySounds::FALSE_PERMISSIONS()->setVolume(0.8));
    }

    /** A setting was turned on (a higher click than {@link toggleOff()}). */
    public static function toggleOn() : PlaySound{
        return self::preset(VanillaPlaySounds::RANDOM_CLICK()->setVolume(0.6)->setPitch(1.3));
    }

    /** A setting was turned off (a lower click than {@link toggleOn()}). */
    public static function toggleOff() : PlaySound{
        return self::preset(VanillaPlaySounds::RANDOM_CLICK()->setVolume(0.6)->setPitch(0.8));
    }

    /** A menu or container was opened. */
    public static function open() : PlaySound{
        return self::preset(VanillaPlaySounds::UI_DRAWER_OPEN()->setVolume(0.7));
    }

    /** A menu or container was closed. */
    public static function close() : PlaySound{
        return self::preset(VanillaPlaySounds::UI_DRAWER_CLOSE()->setVolume(0.7));
    }

    /** Something was placed or saved. */
    public static function confirm() : PlaySound{
        return self::preset(VanillaPlaySounds::VAULT_PLACE()->setVolume(0.8));
    }

    /** A warning that needs attention but is not an error. */
    public static function warn() : PlaySound{
        return self::preset(VanillaPlaySounds::NOTE_BELL()->setVolume(0.7)->setPitch(0.7));
    }

    /** An item was destroyed or discarded. */
    public static function dispose() : PlaySound{
        return self::preset(VanillaPlaySounds::FIZZ()->setVolume(0.5));
    }
}
