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

use pocketmine\player\Player;

/**
 * Per-player feedback sound settings: on/off and volume.
 *
 * The settings live in a file in the server data folder that every shaded copy of this library reads, so a change
 * made through one plugin is seen by all of them at once, and survives a server restart. See the README for why.
 */
final class FeedbackPreferences{

    public const PERMISSION = "playsoundutils.command.feedbacksound";
    public const COMMAND_NAME = "feedbacksound";

    private function __construct(){}

    /** Whether the player wants feedback sounds. A player with no saved setting has them on. */
    public static function isEnabled(Player $player) : bool{
        return FeedbackStorage::get($player->getName())["enabled"];
    }

    /**
     * @throws \RuntimeException if the setting cannot be saved
     */
    public static function setEnabled(Player $player, bool $enabled) : void{
        $record = FeedbackStorage::get($player->getName());
        $record["enabled"] = $enabled;
        FeedbackStorage::put($player->getName(), $record);
    }

    /** The volume multiplier from 0.0 to 1.0 (default 1.0), applied on top of each sound's own volume. */
    public static function getVolume(Player $player) : float{
        return FeedbackStorage::get($player->getName())["volume"];
    }

    /**
     * @param float $volume The volume multiplier, from 0.0 to 1.0
     *
     * @throws \InvalidArgumentException if the volume is out of range
     * @throws \RuntimeException if the setting cannot be saved
     */
    public static function setVolume(Player $player, float $volume) : void{
        if(!is_finite($volume) || $volume < 0.0 || $volume > 1.0){
            throw new \InvalidArgumentException("Volume must be between 0.0 and 1.0");
        }
        $record = FeedbackStorage::get($player->getName());
        $record["volume"] = $volume;
        FeedbackStorage::put($player->getName(), $record);
    }
}
