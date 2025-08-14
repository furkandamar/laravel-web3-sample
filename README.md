
## About Project

It aims to interact with a smart contract called CarWash, running on the Ethereum (or EVM-compatible) network, via a Laravel-based backend API.

The contract allows users to perform car washes for 0.01 ETH and permanently records these transactions on the blockchain. On the API side, both on-chain data reading (viewing) and on-chain writing (mutating) operations can be performed.


- Initiate a transaction with a payment by calling the wash() function.
- Query the total number of washes.
- Fetch all washes records or records for a specific address using pagination.
- Fetch washed events from the blockchain.
- Regular API endpoints with a modern service and controller structure on the Laravel side.



## Packages

- **[web3.php](https://github.com/web3p/web3.php)**
   - Ethereum allows us to communicate with the JSON-RPC API via PHP. We can call contract functions, read data, and send transactions.
- **[ethereum-tx](https://github.com/web3p/ethereum-tx)**
    - Ethereum allows us to sign transactions offline. This way, the private key is securely stored on the server and signed by Laravel before the transaction is sent to the blockchain.
- **[keccak](https://github.com/kornrunner/php-keccak)**
    - It allows us to run the keccak256 hash function used in Ethereum in PHP. It's especially needed for event log filtering (creating the topic0 hash).
- **ext-bcmath**
    - Large numbers in Ethereum (uint256) exceed PHP's standard int capacity. You can perform mathematical operations on large numbers with BCMath.


## Architecture
- **app/Services/EvmService.php**  : Ethereum JSON-RPC, signing and sending operations
- **app/Services/CarWashService.php** : CarWash contract-specific read/write operations
- **app/Http/Controllers/CarWashController.php** : HTTP API endpoints
- **storage/abi/CarWash.json** : ABI file of the contract
- **routes/api.php** : Routes

## Usage

> [!NOTE]
>
> Add these to your .env file and edit them to your liking. 

````
ETH_RPC_URL=https://ethereum-sepolia-rpc.publicnode.com
ETH_CHAIN_ID=11155111 #sepolia eth chain id
ETH_PRIVATE_KEY=YOUR_WALLET_PKEY
CONTRACT_ADDRESS=YOUR_CONTRACT #CarWash contract address 0x7145BFdAAe7130832DFC8225968a3706aBf484B1
````

#### Get Wash Price
```
GET /api/price
```

##### Response
```json
{
  "priceWei": "10000000000000000",
  "priceEth": "0.01"
}
```


#### Get Total Number of Washes
```
GET /api/total
```

##### Response
```json
{
  "total": "5"
}
```


#### List All Washes (Paginated)
```
GET /api/washes?offset=0&limit=10
```

##### Response
```json
{
  "offset": 0,
  "limit": 10,
  "rows": [
    {
      "customer": "0x1234abcd...ef",
      "timestamp": 1723551020
    }
  ]
}
```

#### Get Washes by Address
```
GET /api/washes/0x1234abcd...ef?offset=0&limit=5
```

##### Response
```json
{
  "address": "0x1234abcd...ef",
  "offset": 0,
  "limit": 5,
  "rows": [
    {
      "customer": "0x1234abcd...ef",
      "timestamp": 1723551020
    }
  ]
}
```

#### Trigger a Wash (0.01 ETH)
```
POST /api/wash
Content-Type: application/json

{
  "from": "0x1234abcd...ef"
}
```

##### Response
```json
{
  "txHash": "0xabc123..."
}
```


#### Get Event Logs
```
GET /api/events?fromBlock=0&toBlock=latest
```

##### Response
```json
{
  "items": [
    {
      "blockNumber": 1234567,
      "txHash": "0xabc123...",
      "customer": "0x1234abcd...ef",
      "washId": 1,
      "amountWei": "10000000000000000",
      "at": 1723551020
    }
  ]
}
```

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

## Contact

**[Linkedin](https://www.linkedin.com/in/furkan-damar-2b96ab99/)**
