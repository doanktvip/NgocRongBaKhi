package nro.repositories.interfaces;

import java.sql.Connection;
import nro.models.player.Player;

/**
 * Interface chuẩn cho AccountRepository
 */
public interface IAccountRepository {
    boolean subVnd(Player player, int num);
    boolean buyMembership(Player player, int num);
    boolean checkLogout(Connection con, int userId);
    boolean checkLogout(int userId);
    boolean checkLogout(Player player);
}
