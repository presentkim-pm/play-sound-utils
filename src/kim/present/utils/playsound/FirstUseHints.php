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
 * Remembers which hints a player has already seen, so a tip is shown once.
 *
 * Uses the same shared file as {@link FeedbackPreferences}, so the record is shared by every plugin and survives
 * a server restart.
 */
final class FirstUseHints{

    private function __construct(){}

    /**
     * Records that the player has seen the hint, and tells whether this was the first time.
     *
     * Usage: `if(FirstUseHints::once($player, "myplugin.shop-tip")){ $player->sendTip("..."); }`
     *
     * @param string $key A unique id for the hint, by convention `<plugin>.<id>`
     *
     * @return bool true the first time for this player and key, false afterwards
     *
     * @throws \InvalidArgumentException if the key is empty
     * @throws \RuntimeException if the record cannot be saved. The hint is then not recorded.
     */
    public static function once(Player $player, string $key) : bool{
        if($key === ""){
            throw new \InvalidArgumentException("Hint key must not be empty");
        }
        $record = FeedbackStorage::get($player->getName());
        if(in_array($key, $record["hints"], true)){
            return false;
        }
        $record["hints"][] = $key;
        FeedbackStorage::put($player->getName(), $record);
        return true;
    }
}
