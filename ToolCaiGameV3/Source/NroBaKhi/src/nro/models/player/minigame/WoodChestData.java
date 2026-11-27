package nro.models.player.minigame;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;
import nro.utils.Logger;

/**
 * Đối tượng miền quản lý dữ liệu Rương Gỗ (Đại Hội Võ Thuật 23) của người chơi.
 * Đóng gói 5 thuộc tính trước đây lưu dạng mảng JSON thô [level, goldChallenge, rubyChallenge, lastTimeReward, lastTimePKDHVT23].
 */
public class WoodChestData {

    public int level;
    public long goldChallenge;
    public long rubyChallenge;
    public long lastTimeReward;
    public long lastTimePKDHVT23;

    public WoodChestData() {
        this.level = 0;
        this.goldChallenge = 50_000_000L;
        this.rubyChallenge = 100L;
        this.lastTimeReward = System.currentTimeMillis();
        this.lastTimePKDHVT23 = 0L;
    }

    public void resetDaily() {
        this.level = 0;
        this.goldChallenge = 50_000L;
        this.rubyChallenge = 2L;
    }

    public void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            this.level = 0;
            this.goldChallenge = 50_000_000L;
            this.rubyChallenge = 100L;
            this.lastTimeReward = System.currentTimeMillis();
            this.lastTimePKDHVT23 = 0L;
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null && arr.size() >= 5) {
                this.level = Integer.parseInt(String.valueOf(arr.get(0)));
                this.goldChallenge = Long.parseLong(String.valueOf(arr.get(1)));
                this.rubyChallenge = Long.parseLong(String.valueOf(arr.get(2)));
                this.lastTimeReward = Long.parseLong(String.valueOf(arr.get(3)));
                this.lastTimePKDHVT23 = Long.parseLong(String.valueOf(arr.get(4)));
            }
        } catch (Exception ignored) {
            Logger.error("Failed to parse WoodChestData JSON: " + ignored.getMessage());
        }
    }

    public String toJson() {
        JSONArray arr = new JSONArray();
        arr.add(this.level);
        arr.add(this.goldChallenge);
        arr.add(this.rubyChallenge);
        arr.add(this.lastTimeReward);
        arr.add(this.lastTimePKDHVT23);
        return arr.toJSONString();
    }
}
