package nro.models.player;

/**
 * Đối tượng quản lý tọa độ và vị trí bản đồ của nhân vật.
 *
 * @author By Mr Blue (Refactored by Antigravity)
 */
public class Location {

    public int mapId = 0;                   // ID bản đồ (mặc định 0, sẽ gán theo tộc nhân vật hoặc nạp từ DB)
    public int x = 0;                       // Tọa độ X
    public int y = 0;                       // Tọa độ Y
    public long lastTimeplayerMove;         // Mốc thời gian di chuyển gần nhất

    public Location() {
    }

    public Location(int mapId, int x, int y) {
        this.mapId = mapId;
        this.x = x;
        this.y = y;
    }

    public void set(int mapId, int x, int y) {
        this.mapId = mapId;
        this.x = x;
        this.y = y;
    }

    public void setPosition(int x, int y) {
        this.x = x;
        this.y = y;
    }
}
