import mysql.connector

try:
    # Tentative de connexion au serveur MySQL
    conn = mysql.connector.connect(
        host="127.0.0.1", database="gesco_eco", user="root", password=""
    )

    if conn.is_connected():
        print("IA Connectée")
        conn.close()

except mysql.connector.Error as err:
    print(f"Erreur : {err}")
