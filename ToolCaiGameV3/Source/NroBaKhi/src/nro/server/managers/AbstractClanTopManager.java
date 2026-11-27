package nro.server.managers;

import java.util.Collections;
import java.util.List;
import nro.models.player.Player;

/**
 * Lớp nền dùng chung cho các trình quản lý Bảng Xếp Hạng phó bản bang hội.
 */
public abstract class AbstractClanTopManager {

    private volatile List<Player> list = Collections.emptyList();

    public List<Player> getList() {
        return list;
    }

    protected void setList(List<Player> entries) {
        this.list = entries == null ? Collections.emptyList() : Collections.unmodifiableList(entries);
    }

    public abstract void load();
}
