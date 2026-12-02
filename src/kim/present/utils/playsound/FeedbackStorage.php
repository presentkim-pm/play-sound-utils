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

use pocketmine\Server;

/**
 * Per-player records shared by every shaded copy of this library on the server.
 *
 * All copies read and write the same JSON file in the server data folder, and each copy re-reads the file when its
 * signature (inode, modification time, size) changes, so a change made through one copy is visible to the others
 * on their next call. Changes are written to a temporary file that replaces the real file atomically.
 *
 * @internal Use {@link FeedbackPreferences} and {@link FirstUseHints} instead.
 * @phpstan-type Record array{enabled: bool, volume: float, hints: list<string>}
 */
final class FeedbackStorage{

    public const FILE_NAME = "presentkim_feedback.json";

    private static ?string $path = null;

    /** @var array<string, Record>|null records by lowercase player name, null until the first read */
    private static ?array $records = null;
    private static ?string $signature = null;

    private function __construct(){}

    /** Uses another file instead of the one in the server data folder, and drops the cache. For tests. */
    public static function setPath(?string $path) : void{
        self::$path = $path;
        self::$records = null;
        self::$signature = null;
    }

    public static function getPath() : string{
        return self::$path ??= Server::getInstance()->getDataPath() . self::FILE_NAME;
    }

    /** @return Record */
    public static function get(string $playerName) : array{
        return self::load()[self::key($playerName)] ?? self::defaults();
    }

    /**
     * @param Record $record
     *
     * @throws \RuntimeException if the file cannot be written
     */
    public static function put(string $playerName, array $record) : void{
        $records = self::load();
        $key = self::key($playerName);
        if($record === self::defaults()){
            unset($records[$key]);
        }else{
            $records[$key] = $record;
        }
        ksort($records);

        $path = self::getPath();
        $dir = dirname($path);
        if(!is_dir($dir)){
            throw new \RuntimeException("Directory does not exist: $dir");
        }
        $tmp = $path . "." . bin2hex(random_bytes(4)) . ".tmp";
        $json = json_encode(["version" => 1, "players" => $records], JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        if(@file_put_contents($tmp, $json) === false){
            throw new \RuntimeException("Failed to write $tmp");
        }
        if(!@rename($tmp, $path)){
            @unlink($tmp);
            throw new \RuntimeException("Failed to replace $path");
        }

        self::$records = $records;
        self::$signature = self::signature($path);
    }

    /** @return Record */
    public static function defaults() : array{
        return ["enabled" => true, "volume" => 1.0, "hints" => []];
    }

    private static function key(string $playerName) : string{
        return strtolower($playerName);
    }

    /** @return array<string, Record> */
    private static function load() : array{
        $path = self::getPath();
        $signature = self::signature($path);
        if(self::$records !== null && $signature === self::$signature){
            return self::$records;
        }

        self::$signature = $signature;
        self::$records = self::parse($path);
        return self::$records;
    }

    /** A signature that changes whenever another copy replaces the file. */
    private static function signature(string $path) : string{
        clearstatcache(true, $path);
        $stat = @stat($path);
        if($stat === false){
            return "missing";
        }
        return $stat["ino"] . ":" . $stat["mtime"] . ":" . $stat["size"];
    }

    /**
     * A missing or corrupt file is treated as empty, and invalid entries are dropped.
     *
     * @return array<string, Record>
     */
    private static function parse(string $path) : array{
        $contents = @file_get_contents($path);
        if($contents === false){
            return [];
        }
        try{
            $data = json_decode($contents, true, 8, JSON_THROW_ON_ERROR);
        }catch(\JsonException){
            return [];
        }
        if(!is_array($data) || !is_array($data["players"] ?? null)){
            return [];
        }

        $records = [];
        foreach($data["players"] as $name => $raw){
            if(!is_array($raw)){
                continue;
            }
            $record = self::defaults();
            if(is_bool($raw["enabled"] ?? null)){
                $record["enabled"] = $raw["enabled"];
            }
            $volume = $raw["volume"] ?? null;
            if(is_int($volume) || is_float($volume)){
                $record["volume"] = max(0.0, min(1.0, (float) $volume));
            }
            if(is_array($raw["hints"] ?? null)){
                foreach($raw["hints"] as $hint){
                    if(is_string($hint)){
                        $record["hints"][] = $hint;
                    }
                }
                $record["hints"] = array_values($record["hints"]);
            }
            $records[self::key((string) $name)] = $record;
        }
        return $records;
    }
}
