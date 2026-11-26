package nro.repositories.interfaces;

import nro.models.player.Player;

/**
 * Interface chuẩn cho SuperRankRepository
 */
public interface ISuperRankRepository {
    void load(Player player);
    void save(Player player);
}
