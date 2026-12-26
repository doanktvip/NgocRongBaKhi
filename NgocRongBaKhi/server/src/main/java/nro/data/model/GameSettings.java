package nro.data.model;

public record GameSettings(
        int id,
        String title,
        String description,
        String keywords,
        String siteKey,
        String secretKey,
        String serverName,
        String fanpage,
        String group,
        String zalo,
        String emailSupport,
        boolean status,
        String linkAndroid,
        String linkIos,
        String linkWindows,
        String linkJava,
        String bankName,
        String bankAccount,
        String bankOwner,
        String topupPrefix,
        long topupMinAmount,
        int topupPromoPercent,
        String vietqrTemplate,
        String downloadsJson
) {
}
