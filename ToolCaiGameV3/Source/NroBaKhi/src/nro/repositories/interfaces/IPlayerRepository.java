package nro.repositories.interfaces;

import nro.models.player.Player;

/**
 * Interface chuẩn cho PlayerRepository
 */
public interface IPlayerRepository {
    Player findById(long id);
    boolean create(int userId, String name, byte gender, int hair);
    void save(Player player);
}
