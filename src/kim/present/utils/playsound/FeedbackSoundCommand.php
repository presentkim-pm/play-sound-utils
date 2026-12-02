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

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;

/**
 * `/feedbacksound [on|off|volume <0~1>]`, registered by {@link FeedbackPreferences::registerCommand()}.
 *
 * Messages are built in (English and Korean) so that this library needs no translation dependency.
 *
 * @internal
 */
final class FeedbackSoundCommand extends Command{

    private const USAGE = "/feedbacksound [on|off|volume <0~1>]";

    /** Registers the permission (granted to everyone by default) if it is not registered yet, then the command. */
    public function __construct(){
        $manager = PermissionManager::getInstance();
        if($manager->getPermission(FeedbackPreferences::PERMISSION) === null){
            $user = $manager->getPermission(DefaultPermissions::ROOT_USER);
            DefaultPermissions::registerPermission(
                new Permission(FeedbackPreferences::PERMISSION, "Allows players to change their feedback sound settings"),
                $user === null ? [] : [$user]
            );
        }
        parent::__construct(
            FeedbackPreferences::COMMAND_NAME,
            "Change your feedback sound settings",
            self::USAGE
        );
        $this->setPermission(FeedbackPreferences::PERMISSION);
    }

    /** @param string[] $args */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void{
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in game.");
            return;
        }
        if(!$this->testPermission($sender)){
            return;
        }

        $ko = str_starts_with(strtolower($sender->getLocale()), "ko");
        try{
            $this->handle($sender, $args, $ko);
        }catch(\RuntimeException){
            FeedbackSounds::error()->send($sender);
            $sender->sendMessage($ko ? "설정을 저장하지 못했습니다." : "Could not save your setting.");
        }
    }

    /**
     * @param string[] $args
     *
     * @throws \RuntimeException if a setting cannot be saved
     */
    private function handle(Player $player, array $args, bool $ko) : void{
        $sub = strtolower($args[0] ?? "");
        if($sub === ""){
            $player->sendMessage($this->status($player, $ko));
        }elseif($sub === "on"){
            FeedbackPreferences::setEnabled($player, true);
            FeedbackSounds::toggleOn()->send($player);
            $player->sendMessage($ko ? "피드백 소리를 켰습니다." : "Feedback sounds are now on.");
        }elseif($sub === "off"){
            // Played first, because it would be skipped once the setting is off.
            FeedbackSounds::toggleOff()->send($player);
            FeedbackPreferences::setEnabled($player, false);
            $player->sendMessage($ko ? "피드백 소리를 껐습니다." : "Feedback sounds are now off.");
        }elseif($sub === "volume"){
            $value = $args[1] ?? "";
            if(!is_numeric($value) || (float) $value < 0.0 || (float) $value > 1.0){
                FeedbackSounds::error()->send($player);
                $player->sendMessage($ko ? "음량은 0에서 1 사이의 수로 입력하세요. 예: /feedbacksound volume 0.5" : "Enter a volume from 0 to 1, e.g. /feedbacksound volume 0.5");
                return;
            }
            FeedbackPreferences::setVolume($player, (float) $value);
            FeedbackSounds::toggleOn()->send($player);
            $player->sendMessage($ko ? "피드백 소리 음량을 " . $this->percent((float) $value) . "%로 바꿨습니다." : "Feedback sound volume set to " . $this->percent((float) $value) . "%.");
        }else{
            FeedbackSounds::error()->send($player);
            $player->sendMessage($ko ? "사용법: " . self::USAGE : "Usage: " . self::USAGE);
        }
    }

    private function status(Player $player, bool $ko) : string{
        $enabled = FeedbackPreferences::isEnabled($player);
        $volume = $this->percent(FeedbackPreferences::getVolume($player));
        if($ko){
            return "피드백 소리: " . ($enabled ? "켜짐" : "꺼짐") . " (음량 $volume%)\n사용법: " . self::USAGE;
        }
        return "Feedback sounds: " . ($enabled ? "on" : "off") . " (volume $volume%)\nUsage: " . self::USAGE;
    }

    private function percent(float $volume) : string{
        return (string) round($volume * 100);
    }
}
