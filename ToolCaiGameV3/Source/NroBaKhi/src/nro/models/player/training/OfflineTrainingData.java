package nro.models.player.training;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Đối tượng miền quản lý Dữ Liệu Ủy Thác Luyện Tập Offline (data_luyentap).
 * Đóng gói toàn bộ 10 thông số:
 * [level, autoTrain, mapId, tnsm, lastTimeOffline, top, time, lastTime, lastTop, lastRewardTime].
 */
public class OfflineTrainingData {

    public int level;
    public boolean autoTrain;
    public int mapId;
    public int tnsm;
    public long lastTimeOffline;
    public int top;
    public int time;
    public long lastTime;
    public int lastTop;
    public long lastRewardTime;

    public OfflineTrainingData() {
        reset();
    }

    public void reset() {
        this.level = 0;
        this.autoTrain = false;
        this.mapId = -1;
        this.tnsm = 0;
        this.lastTimeOffline = System.currentTimeMillis();
        this.top = 0;
        this.time = 0;
        this.lastTime = 0L;
        this.lastTop = 0;
        this.lastRewardTime = 0L;
    }

    public void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            reset();
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null && arr.size() >= 5) {
                this.level = Integer.parseInt(String.valueOf(arr.get(0)));
                this.autoTrain = Boolean.parseBoolean(String.valueOf(arr.get(1)));
                this.mapId = Integer.parseInt(String.valueOf(arr.get(2)));
                this.tnsm = Integer.parseInt(String.valueOf(arr.get(3)));
                this.lastTimeOffline = Long.parseLong(String.valueOf(arr.get(4)));
                if (arr.size() > 5) {
                    this.top = Integer.parseInt(String.valueOf(arr.get(5)));
                    this.time = Integer.parseInt(String.valueOf(arr.get(6)));
                    this.lastTime = Long.parseLong(String.valueOf(arr.get(7)));
                    this.lastTop = Integer.parseInt(String.valueOf(arr.get(8)));
                    this.lastRewardTime = Long.parseLong(String.valueOf(arr.get(9)));
                }
            } else {
                reset();
            }
        } catch (Exception e) {
            reset();
        }
    }

    public String toJson() {
        JSONArray arr = new JSONArray();
        arr.add(this.level);
        arr.add(this.autoTrain);
        arr.add(this.mapId);
        arr.add(this.tnsm);
        arr.add(this.lastTimeOffline);
        arr.add(this.top);
        arr.add(this.time);
        arr.add(this.lastTime);
        arr.add(this.lastTop);
        arr.add(this.lastRewardTime);
        return arr.toJSONString();
    }
}
