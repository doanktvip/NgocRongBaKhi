package nro.services;

import nro.models.player.badges.BadgesData;
import nro.models.player.Player;

/**
 *
 * @author By Mr Blue
 * 
 */

public class BadgesService {

    public static void turnOnBadges(Player player, int id) {
        if (player.dataBadges != null) {
            for (BadgesData data : player.dataBadges) {
                if (data.idBadGes == id) {
                    data.isUse = true;
                } else {
                    data.isUse = false;
                }
            }
        }
    }

}
